<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangePasswordFormType;
use App\Form\DeleteAccountFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/account')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
class AccountController extends AbstractController
{
    #[Route('', name: 'app_account', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('account/index.html.twig', [
            'changePasswordForm' => $this->createChangePasswordForm($user),
            'deleteForm' => $this->createDeleteAccountForm(),
        ]);
    }

    #[Route('/password', name: 'app_account_password', methods: ['POST'])]
    public function changePassword(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $changePasswordForm = $this->createChangePasswordForm($user);
        $changePasswordForm->handleRequest($request);

        if ($changePasswordForm->isSubmitted() && $changePasswordForm->isValid()) {
            $plainPassword = (string) $changePasswordForm->get('plainPassword')->getData();

            if ($passwordHasher->isPasswordValid($user, $plainPassword)) {
                $changePasswordForm->get('plainPassword')->get('first')->addError(
                    new FormError('Nowe hasło musi różnić się od aktualnego hasła.')
                );

                return $this->render('account/index.html.twig', [
                    'changePasswordForm' => $changePasswordForm,
                    'deleteForm' => $this->createDeleteAccountForm(),
                ]);
            }

            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            $entityManager->flush();

            $request->getSession()->migrate(true);
            $this->addFlash('success', 'Hasło zostało zmienione.');

            return $this->redirectToRoute('app_account');
        }

        return $this->render('account/index.html.twig', [
            'changePasswordForm' => $changePasswordForm,
            'deleteForm' => $this->createDeleteAccountForm(),
        ]);
    }

    #[Route('/delete', name: 'app_account_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        EntityManagerInterface $entityManager,
        Security $security,
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createDeleteAccountForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $userId = $user->getId();
            $security->logout(false);

            $entityManager->wrapInTransaction(static function (EntityManagerInterface $em) use ($userId): void {
                $managedUser = $em->find(User::class, $userId);
                if (null === $managedUser) {
                    return;
                }

                $em->createQuery('DELETE FROM App\Entity\ResetPasswordRequest r WHERE r.user = :user')
                    ->setParameter('user', $managedUser)
                    ->execute();

                $em->remove($managedUser);
                $em->flush();
            });

            $this->addFlash('success', 'Konto oraz wszystkie powiązane dane zostały trwale usunięte.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('account/index.html.twig', [
            'changePasswordForm' => $this->createChangePasswordForm($user),
            'deleteForm' => $form,
        ]);
    }

    private function createChangePasswordForm(User $user): FormInterface
    {
        return $this->createForm(ChangePasswordFormType::class, options: [
            'action' => $this->generateUrl('app_account_password'),
            'require_current_password' => true,
            'user_email' => $user->getEmail(),
        ]);
    }

    private function createDeleteAccountForm(): FormInterface
    {
        return $this->createForm(DeleteAccountFormType::class, options: [
            'action' => $this->generateUrl('app_account_delete'),
        ]);
    }
}
