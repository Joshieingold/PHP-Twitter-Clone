<?php

class Tweet 
{
    private int $id;
    private string $text;
    private User $user;
    private ?Tweet $originalTweet; // CAN BE NULL
    private ?Tweet $replyTo; // CAN BE NULL
    private DateTimeImmutable $dateCreated;

    public function __construct() {
    }
    /////////////////////////
    // Getters and Setters //
    /////////////////////////
    
    final public function getId(): int {
        return $this->id;
    }
    final public function setId(int $value): void {
        $this->id = $value;
    }

    final public function getText(): string {
        return $this->text;
    }
    final public function setText(string $value): void {
        $this->text = $value;
    }
    final public function getOriginalTweet(): ?Tweet{
        return $this->originalTweet;
    }
    final public function setOriginalTweet(?Tweet $value): void {
        $this->originalTweet = $value;
    }
    final public function getUser(): User {
        return $this->user;
    }
    final public function setUser(User $value): void {
        $this->user = $value;
    }
    final public function getReplyTo(): ?Tweet {
        return $this->replyTo;
    }
    final public function setReplyTo(?Tweet $value): void {
        $this->replyTo = $value;
    }
    final public function getDateCreated(): DateTimeImmutable 
    {
        return $this->dateCreated;
    }
    public function setDateCreated(DateTimeImmutable $value): void
    {
        $this->dateCreated = $value;
    }
}
