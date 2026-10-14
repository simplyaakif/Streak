<?php

namespace App\Mcp\Tools\Staff;

use App\Mcp\Tools\PortalTool;
use App\Models\Employee;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List employees with designation, contact details and whether they are active or a teacher. Salary details are not included.')]
class ListEmployeesTool extends PortalTool
{
    public function permission(): string
    {
        return 'employee_access';
    }

    public function handle(Request $request): Response
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'active_only' => ['nullable', 'boolean'],
        ]);

        $employees = Employee::query()
            ->when($request->get('search'), fn ($builder, $search) => $builder->where('name', 'like', "%{$search}%"))
            ->when(filter_var($request->get('active_only', true), FILTER_VALIDATE_BOOLEAN), fn ($builder) => $builder->where('is_active', 1))
            ->orderBy('name')
            ->get(['id', 'name', 'designation', 'mobile', 'email', 'is_active', 'is_teacher']);

        return Response::json($employees->map(fn (Employee $employee): array => [
            'id' => $employee->id,
            'name' => $employee->name,
            'designation' => Employee::DESIGNATION[$employee->designation] ?? $employee->designation,
            'mobile' => $employee->mobile,
            'email' => $employee->email,
            'is_active' => (bool) $employee->is_active,
            'is_teacher' => (bool) $employee->is_teacher,
        ])->all());
    }

    /**
     * @return array<string, \Illuminate\Contracts\JsonSchema\JsonSchema>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part of the employee name.'),
            'active_only' => $schema->boolean()->description('Defaults to true.'),
        ];
    }
}
