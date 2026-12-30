<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Controller\Management;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ShopBundle\Controller\Management\ShopSettingsCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use PHPUnit\Framework\TestCase;

class ShopSettingsCrudControllerTest extends TestCase
{
    // The list asks the role of the row it leads to, EasyAdmin leaving it open otherwise
    public function testTheListAsksTheRoleOfItsRow(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnArgument(0);

        $class = new \ReflectionClass(ShopSettingsCrudController::class);
        $controller = $class->newInstanceWithoutConstructor();
        $class->getProperty('configService')->setValue($controller, $configService);

        $permissions = $controller->configureActions(Actions::new()->add(Crud::PAGE_INDEX, Action::EDIT))->getAsDto(null)->getActionPermissions();

        $this->assertSame('site-role-admin', $permissions[Action::INDEX] ?? null);
        $this->assertSame('site-role-admin', $permissions[Action::EDIT] ?? null);
    }
}
