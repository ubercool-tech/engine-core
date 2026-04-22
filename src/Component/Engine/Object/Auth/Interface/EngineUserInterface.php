<?php

namespace Engine\Component\Engine\Object\Auth\Interface;

interface EngineUserInterface
{
    /**
     * @return EngineUserRoleInterface
     */
    public function getRole(): EngineUserRoleInterface;

    /**
     * @return int|null
     */
    public function getId(): ?int;
}
