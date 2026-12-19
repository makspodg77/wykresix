<?php

namespace App\Entity;

use App\Enum\ChartType;
use App\Repository\ChartRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ChartRepository::class)]
class Chart
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $name = null;

    #[ORM\Column(enumType: ChartType::class)]
    private ?ChartType $type = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $title = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $xAxisLabel = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $yAxisLabel = null;

    #[ORM\Column]
    private ?bool $showLegend = null;

    #[ORM\Column(length: 64, nullable: true, unique: true)]
    private ?string $shareToken = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToOne(inversedBy: 'charts')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Category $category = null;

    /**
     * @var Collection<int, ChartColor>
     */
    #[ORM\OneToMany(targetEntity: ChartColor::class, mappedBy: 'chart', orphanRemoval: true)]
    private Collection $colors;

    public function __construct()
    {
        $this->colors = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getType(): ?ChartType
    {
        return $this->type;
    }

    public function setType(ChartType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getXAxisLabel(): ?string
    {
        return $this->xAxisLabel;
    }

    public function setXAxisLabel(?string $xAxisLabel): static
    {
        $this->xAxisLabel = $xAxisLabel;

        return $this;
    }

    public function getYAxisLabel(): ?string
    {
        return $this->yAxisLabel;
    }

    public function setYAxisLabel(?string $yAxisLabel): static
    {
        $this->yAxisLabel = $yAxisLabel;

        return $this;
    }

    public function isShowLegend(): ?bool
    {
        return $this->showLegend;
    }

    public function setShowLegend(bool $showLegend): static
    {
        $this->showLegend = $showLegend;

        return $this;
    }

    public function getShareToken(): ?string
    {
        return $this->shareToken;
    }

    public function setShareToken(?string $shareToken): static
    {
        $this->shareToken = $shareToken;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    /**
     * @return Collection<int, ChartColor>
     */
    public function getColors(): Collection
    {
        return $this->colors;
    }

    public function addColor(ChartColor $color): static
    {
        if (!$this->colors->contains($color)) {
            $this->colors->add($color);
            $color->setChart($this);
        }

        return $this;
    }

    public function removeColor(ChartColor $color): static
    {
        if ($this->colors->removeElement($color)) {
            // set the owning side to null (unless already changed)
            if ($color->getChart() === $this) {
                $color->setChart(null);
            }
        }

        return $this;
    }
}
