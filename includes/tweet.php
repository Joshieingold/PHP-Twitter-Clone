<?php

class Tweet 
{
    private int $id;
    private string $text;
    private int $userId;
    private int $replyToId;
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
    final public function getUserId(): int {
        return $this->userId;
    }
    final public function setUserId(int $value): void {
        $this->userId = $value;
    }
    final public function getReplyToId(): int {
        return $this->replyToId;
    }
    final public function setReplyToId(int $value): void {
        $this->replyToId = $value;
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
