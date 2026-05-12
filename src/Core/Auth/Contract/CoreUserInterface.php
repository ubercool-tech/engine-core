<?php

namespace Engine\Core\Auth\Contract;

interface CoreUserInterface
{
    /**
     * @return CoreUserRoleInterface|null
     */
    public function getRole(): ?CoreUserRoleInterface;

    /**
     * @return int|null
     */
    public function getId(): ?int;

    /**
     * @return string|null
     */
    public function getName(): ?string;
}
