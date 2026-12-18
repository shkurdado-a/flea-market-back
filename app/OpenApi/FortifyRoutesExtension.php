<?php

namespace App\OpenApi;

use App\Http\Resources\Auth\UserResource;
use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\BooleanType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType as ObjectSchema;
use Dedoc\Scramble\Support\RouteInfo;
use Dedoc\Scramble\Support\Type\ObjectType;

/**
 * Describes the parts of Fortify's login and logout routes that Scramble cannot infer from vendor code.
 */
class FortifyRoutesExtension extends OperationExtension
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        match ($routeInfo->route->getName()) {
            'login.store' => $this->describeLogin($operation),
            'logout' => $this->describeLogout($operation),
            default => null,
        };
    }

    /**
     * Fortify validates `remember` with `sometimes` only and reads it as a boolean;
     * a successful login answers through App\Http\Responses\LoginResponse.
     */
    private function describeLogin(Operation $operation): void
    {
        $schema = $operation->requestBodyObject?->getContent('application/json')->schema;

        if ($schema instanceof Reference) {
            $schema = $schema->resolve();
        }

        if ($schema instanceof Schema && $schema->type instanceof ObjectSchema) {
            $schema->type->addProperty('remember', new BooleanType);
        }

        $this->replaceSuccessResponse(
            $operation,
            $this->openApiTransformer->toResponse(new ObjectType(UserResource::class)),
        );
    }

    /**
     * Fortify answers a JSON logout request with an empty 204 response.
     */
    private function describeLogout(Operation $operation): void
    {
        $this->replaceSuccessResponse($operation, Response::make(204)->setDescription('No content'));
    }

    private function replaceSuccessResponse(Operation $operation, Response|Reference|null $success): void
    {
        if ($success === null) {
            return;
        }

        $operation->responses = [
            $success,
            ...array_filter(
                $operation->responses ?? [],
                fn (Response|Reference $response): bool => ! $response instanceof Response || $response->code !== 200,
            ),
        ];
    }
}
