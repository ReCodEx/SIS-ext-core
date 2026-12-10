<?php

namespace App\Model\Entity;

use Doctrine\ORM\Mapping as ORM;
use DateTime;
use JsonSerializable;
use InvalidArgumentException;

#[ORM\Entity]
class SisUser implements JsonSerializable
{
    use CreatableEntity;
    use UpdatableEntity;

    /**
     * Also known as UKCO.
     */
    #[ORM\Id]
    #[ORM\Column(type: 'string', unique: true)]
    protected string $id;

    /**
     * Alphanumerical login generated from name (which is used as alternative login to SIS).
     */
    #[ORM\Column(type: 'string', unique: true, nullable: true)]
    protected ?string $login = null;

    #[ORM\Column(type: 'string')]
    protected string $titlesBeforeName;

    #[ORM\Column(type: 'string')]
    protected string $firstName;

    #[ORM\Column(type: 'string')]
    protected string $lastName;

    #[ORM\Column(type: 'string')]
    protected string $titlesAfterName;

    /**
     * Primary email (must be one of the emails in allEmails).
     */
    #[ORM\Column(type: 'string')]
    protected string $email = '';

    /**
     * JSON-encoded array of all emails that were loaded from SIS API.
     */
    #[ORM\Column(type: 'text', length: 65535)]
    protected string $allEmails;

    #[ORM\Column(type: 'boolean')]
    protected bool $student = false;

    #[ORM\Column(type: 'boolean')]
    protected bool $teacher = false;

    public function __construct(
        string $id,
        string $login,
        array $emails,
        string $firstName,
        string $lastName,
        string $titlesBeforeName = '',
        string $titlesAfterName = '',
        bool $student = false,
        bool $teacher = false,
    ) {
        $this->id = $id;
        $this->login = $login;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->titlesBeforeName = $titlesBeforeName;
        $this->titlesAfterName = $titlesAfterName;
        $this->student = $student;
        $this->teacher = $teacher;
        $this->createdAt = new DateTime();
        $this->updatedAt = new DateTime();

        $this->setAllEmails($emails);
    }

    /*
     * Accessors
     */

    public function getId(): string
    {
        return $this->id;
    }

    public function getLogin(): ?string
    {
        return $this->login;
    }

    public function setLogin(?string $login): void
    {
        $this->login = $login;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
    }

    public function getTitlesBeforeName(): string
    {
        return $this->titlesBeforeName;
    }

    public function setTitlesBeforeName(string $titlesBeforeName): void
    {
        $this->titlesBeforeName = $titlesBeforeName;
    }

    public function getTitlesAfterName(): string
    {
        return $this->titlesAfterName;
    }

    public function setTitlesAfterName(string $titlesAfterName): void
    {
        $this->titlesAfterName = $titlesAfterName;
    }

    public function getNameParts(): array
    {
        return [
            "titlesBeforeName" => $this->titlesBeforeName,
            "firstName" => $this->firstName,
            "lastName" => $this->lastName,
            "titlesAfterName" => $this->titlesAfterName,
        ];
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        if (!in_array($email, $this->getAllEmails())) {
            throw new InvalidArgumentException("Primary email must be one of the emails in allEmails.");
        }
        $this->email = $email;
    }

    public function getAllEmails(): array
    {
        $emails = json_decode($this->allEmails, true) ?? [];
        return is_array($emails) ? $emails : [];
    }

    /**
     * Set all emails that were loaded from SIS API.
     * If the primary email is not in the list, it will be set to the first email in the new list.
     */
    public function setAllEmails(array $emails): void
    {
        if (!$emails) {
            throw new InvalidArgumentException("At least one email must be specified.");
        }

        $emails = array_values($emails);
        foreach ($emails as $email) {
            if (!is_string($email) || !$email) {
                throw new InvalidArgumentException("All emails must be (non-empty) strings.");
            }
        }

        $this->allEmails = json_encode($emails);

        if (!$this->email || !in_array($this->email, $emails)) {
            $this->email = $emails[0] ?? '';
        }
    }

    public function getStudent(): bool
    {
        return $this->student;
    }

    public function setStudent(bool $student): void
    {
        $this->student = $student;
    }

    public function getTeacher(): bool
    {
        return $this->teacher;
    }

    public function setTeacher(bool $teacher): void
    {
        $this->teacher = $teacher;
    }


    // JSON interface

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->getId(),
            'login' => $this->getLogin(),
            'name' => $this->getNameParts(),
            'email' => $this->getEmail(),
            'allEmails' => $this->getAllEmails(),
            'createdAt' => $this->getCreatedAt()->getTimestamp(),
            'updatedAt' => $this->getUpdatedAt()->getTimestamp(),
        ];
    }
}
