<?php

declare(strict_types=1);

namespace App\Lsp\Draft;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[AsTaggedItem(priority: 150)]
final readonly class DraftValueResolver implements ValueResolverInterface
{
    public function __construct(
        private DraftStore $drafts,
    ) {}

    /**
     * @return iterable<Draft>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        $token = $request->attributes->get($argument->getName());

        if ($argument->getType() !== Draft::class || !is_string($token)) {
            return [];
        }

        return [$this->drafts->get($token) ?? throw new NotFoundHttpException('Uploaded file is no longer available.')];
    }
}
