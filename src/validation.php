<?php
declare(strict_types=1);

const PROGRAMS = ['BSIT', 'BSIS', 'BSCS'];

/** Returns a trimmed string for scalar input, or null for arrays/objects. */
function textValue(mixed $value): ?string
{
    if ($value === null) {
        return '';
    }
    if (is_array($value) || is_object($value)) {
        return null;
    }
    return trim((string)$value);
}

/** Validates a student payload (POST/PUT). Responds 422 and exits on failure. */
function validateStudent(array $data): array
{
    $first   = textValue($data['first_name'] ?? '');
    $middle  = textValue($data['middle_initial'] ?? '');
    $last    = textValue($data['last_name'] ?? '');
    $program = $data['program'] ?? '';
    $rawYear = $data['year_level'] ?? null;
    $year    = (is_bool($rawYear) || is_array($rawYear))
        ? false
        : filter_var($rawYear, FILTER_VALIDATE_INT);

    $errors = [];

    if ($first === null || $first === '' || mb_strlen($first) > 80) {
        $errors['first_name'] = 'Required; maximum 80 characters.';
    }
    if ($middle === null || ($middle !== '' && mb_strlen($middle) > 1)) {
        $errors['middle_initial'] = 'Use one character or an empty string.';
    }
    if ($last === null || $last === '' || mb_strlen($last) > 80) {
        $errors['last_name'] = 'Required; maximum 80 characters.';
    }
    if (!in_array($program, PROGRAMS, true)) {
        $errors['program'] = 'Must be BSIT, BSIS, or BSCS.';
    }
    if ($year === false || $year < 1 || $year > 4) {
        $errors['year_level'] = 'Must be an integer from 1 to 4.';
    }

    if ($errors) {
        respond(422, ['error' => 'Validation failed', 'details' => $errors]);
    }

    return [
        'first_name'     => $first,
        'middle_initial' => ($middle === '') ? null : $middle,
        'last_name'      => $last,
        'program'        => $program,
        'year_level'     => $year,
    ];
}

/**
 * Validates GET collection query parameters: program, q (search), limit, offset.
 * Responds 400 on invalid values.
 *
 * @return array{where:string, params:array<string,string>, limit:?int, offset:int}
 */
function parseListParams(array $query): array
{
    $errors = [];
    $where  = [];
    $params = [];

    if (isset($query['program']) && $query['program'] !== '') {
        if (!is_string($query['program']) || !in_array($query['program'], PROGRAMS, true)) {
            $errors['program'] = 'Must be BSIT, BSIS, or BSCS.';
        } else {
            $where[]           = 'program = :program';
            $params['program'] = $query['program'];
        }
    }

    if (isset($query['q']) && $query['q'] !== '') {
        if (!is_string($query['q']) || mb_strlen(trim($query['q'])) > 80) {
            $errors['q'] = 'Search text must be a string of at most 80 characters.';
        } elseif (trim($query['q']) !== '') {
            $like           = '%' . trim($query['q']) . '%';
            $where[]        = '(first_name LIKE :q_first OR last_name LIKE :q_last)';
            $params['q_first'] = $like;
            $params['q_last']  = $like;
        }
    }

    $limit     = null;
    $offset    = 0;
    $paginated = isset($query['limit']) || isset($query['offset']);

    if ($paginated) {
        $limit = 25;
        if (isset($query['limit'])) {
            $v = is_string($query['limit'])
                ? filter_var($query['limit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]])
                : false;
            if ($v === false) {
                $errors['limit'] = 'Must be an integer from 1 to 100.';
            } else {
                $limit = $v;
            }
        }
        if (isset($query['offset'])) {
            $v = is_string($query['offset'])
                ? filter_var($query['offset'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])
                : false;
            if ($v === false) {
                $errors['offset'] = 'Must be an integer of 0 or more.';
            } else {
                $offset = $v;
            }
        }
    }

    if ($errors) {
        respond(400, ['error' => 'Invalid query parameters', 'details' => $errors]);
    }

    return [
        'where'  => $where ? 'WHERE ' . implode(' AND ', $where) : '',
        'params' => $params,
        'limit'  => $limit,
        'offset' => $offset,
    ];
}
