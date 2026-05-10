<?php

namespace Engine\Core\Auth\Contract;

interface EngineUserInterface
{
    /**
     * @return EngineUserRoleInterface|null
     */
    public function getRole(): ?EngineUserRoleInterface;

    /**
     * @return int|null
     */
    public function getId(): ?int;

    /**
     * @return string|null
     */
    public function getName(): ?string;

    /**
     * @return string|null
     */
    public function getPassword(): ?string;
}
