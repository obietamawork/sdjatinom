<?php

namespace App\Services\Ai;

class AiActionRegistry
{
    /** @var array<string, array{allowed_params: string[], max_actions: int}> */
    private array $definitions;

    public function __construct()
    {
        $this->definitions = [
            'none' => [
                'allowed_params' => [],
                'max_actions' => 0,
            ],
            'show_source' => [
                'allowed_params' => ['source_index'],
                'max_actions' => 5,
            ],
            'open_public_page' => [
                'allowed_params' => ['slug', 'label'],
                'max_actions' => 3,
            ],
            'suggest_search_query' => [
                'allowed_params' => ['query'],
                'max_actions' => 3,
            ],
            'ask_clarifying_question' => [
                'allowed_params' => ['question'],
                'max_actions' => 1,
            ],
            'ppdb_view_requirements' => ['allowed_params' => [], 'max_actions' => 5],
            'ppdb_view_schedule' => ['allowed_params' => [], 'max_actions' => 5],
            'ppdb_explain_process' => ['allowed_params' => [], 'max_actions' => 5],
            'ppdb_open_form' => ['allowed_params' => [], 'max_actions' => 5],
            'ppdb_check_documents' => ['allowed_params' => [], 'max_actions' => 5],
            'contact_school' => ['allowed_params' => [], 'max_actions' => 5],
            'complaint_choose_anonymous' => ['allowed_params' => [], 'max_actions' => 5],
            'complaint_include_contact' => ['allowed_params' => [], 'max_actions' => 5],
            'complaint_explain_process' => ['allowed_params' => [], 'max_actions' => 5],
            'complaint_open_form' => ['allowed_params' => [], 'max_actions' => 5],
        ];
    }

    /**
     * Check whether an action name is allowed.
     */
    public function isAllowed(string $action): bool
    {
        return isset($this->definitions[$action]);
    }

    /**
     * Validate a single action with its parameters.
     *
     * @param  array{action: string, params?: array<string, mixed>}  $actionData
     * @return array{valid: bool, error?: string}
     */
    public function validateAction(array $actionData): array
    {
        $action = $actionData['action'] ?? '';

        if (! $this->isAllowed($action)) {
            return ['valid' => false, 'error' => "Action '{$action}' is not in the whitelist."];
        }

        $def = $this->definitions[$action];
        $params = $actionData['params'] ?? [];

        if ($action === 'none' && ! empty($params)) {
            return ['valid' => false, 'error' => "Action 'none' must not have parameters."];
        }

        foreach ($params as $key => $value) {
            if (! in_array($key, $def['allowed_params'], true)) {
                return ['valid' => false, 'error' => "Parameter '{$key}' is not allowed for action '{$action}'."];
            }

            if ($key === 'source_index' && (! is_int($value) || $value < 0)) {
                return ['valid' => false, 'error' => "Parameter '{$key}' must be a non-negative integer."];
            }

            if (in_array($key, ['label', 'query', 'question'], true) && (! is_string($value) || mb_strlen($value) > 500)) {
                return ['valid' => false, 'error' => "Parameter '{$key}' must be a string (max 500 characters)."];
            }
        }

        return ['valid' => true];
    }

    /**
     * Validate a list of actions from structured AI output.
     *
     * @param  array<int, array{action: string, params?: array<string, mixed>}>  $actions
     * @return array{valid: bool, error?: string}
     */
    public function validateActionList(array $actions): array
    {
        if (count($actions) > 5) {
            return ['valid' => false, 'error' => 'Too many actions (max 5).'];
        }

        $seen = [];
        foreach ($actions as $i => $actionData) {
            if (! is_array($actionData)) {
                return ['valid' => false, 'error' => "Action at index {$i} must be an object, not a plain value."];
            }

            $action = $actionData['action'] ?? '';

            if (isset($seen[$action])) {
                return ['valid' => false, 'error' => "Duplicate action '{$action}' at index {$i}."];
            }
            $seen[$action] = true;

            $result = $this->validateAction($actionData);
            if (! $result['valid']) {
                return $result;
            }

            $def = $this->definitions[$action];
            if (count($actions) > $def['max_actions']) {
                return ['valid' => false, 'error' => "Too many '{$action}' actions (max {$def['max_actions']})."];
            }
        }

        return ['valid' => true];
    }

    /**
     * Validate URL policy for open_public_page action.
     */
    public function validatePublicPageSlug(string $slug): bool
    {
        if (empty($slug)) {
            return false;
        }

        // Must not be an admin path
        if (str_starts_with($slug, 'admin/') || str_starts_with($slug, '/admin')) {
            return false;
        }

        // Must not be an absolute URL or protocol-relative
        if (preg_match('#^(https?:|javascript:|//)#i', $slug)) {
            return false;
        }

        // Must not contain path traversal
        if (str_contains($slug, '..')) {
            return false;
        }

        // Must match known public route pattern
        if (! preg_match('#^[a-z0-9/_-]+$#', $slug)) {
            return false;
        }

        return true;
    }
}
