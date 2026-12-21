<?php

/*
 * This file is part of the Calculation package.
 *
 * (c) bibi.nu <bibi@bibi.nu>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Form\Task;

use App\Form\Task\TaskComputeResultType;
use App\Form\Type\PlainType;
use App\Tests\Form\PreloadedExtensionsTrait;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Translation\IdentityTranslator;

#[AllowMockObjectsWithoutExpectations]
final class TaskComputeResultTypeTest extends TypeTestCase
{
    use PreloadedExtensionsTrait;
    use TaskTrait;

    public function testFormView(): void
    {
        $formData = [
            'task' => null,
            'quantity' => 1,
        ];
        $view = $this->factory->create(TaskComputeResultType::class, $formData)
            ->createView();

        foreach (\array_keys($formData) as $key) {
            self::assertArrayHasKey($key, $view->children);
            self::assertSame((string) $formData[$key], $view->children[$key]->vars['value']);
        }
    }

    public function testFormViewSimpleWidget(): void
    {
        $data = [
            'task' => $this->getTask(),
            'quantity' => 1,
        ];
        $children = $this->factory
            ->create(TaskComputeResultType::class, $data, ['simple_widget' => true])
            ->createView()
            ->children;

        self::assertArrayHasKey('task', $children);
        self::assertArrayHasKey('quantity', $children);
        self::assertSame((string) $data['task']->id, $children['task']->vars['value']);
        self::assertSame((string) $data['quantity'], $children['quantity']->vars['value']);
    }

    public function testSubmitValidData(): void
    {
        $task = $this->getTask();
        $formData = [
            'task' => $task->id,
            'quantity' => 1.0,
        ];
        $model = [
            'task' => null,
            'quantity' => 0.0,
        ];
        $form = $this->factory->create(TaskComputeResultType::class, $model);
        $form->submit($formData);
        self::assertTrue($form->isSynchronized());
    }

    #[\Override]
    protected function getPreloadedExtensions(): array
    {
        return [
            $this->getTaskEntityType(),
            new PlainType(new IdentityTranslator()),
        ];
    }
}
