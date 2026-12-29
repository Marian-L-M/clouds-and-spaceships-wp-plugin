<?php

defined('ABSPATH') || exit;

/**
 * Formulas of calculated variables: numbers, number variables, + - * / % and
 * parentheses. % is the remainder of a division.
 *
 * People write variables by key (current_year - birth_year). Stored formulas
 * name them by UUID in braces ({…} - {…}), so renaming a key breaks nothing.
 * Both spellings are read everywhere.
 *
 * Nothing here is ever handed to eval() or to the database as code: a formula
 * is cut into the tokens below, and anything else is an error.
 */

const CLOUANSP_VARIABLES_OPERATORS = ['+' => 1, '-' => 1, '*' => 2, '/' => 2, '%' => 2, 'negate' => 3];

/**
 * Cuts a formula into tokens.
 *
 * @param array<string, string> $uids UUIDs of the number variables, by key.
 * @return array[]|WP_Error Each with type (number|variable|operator) and value.
 */
function clouansp_variables_parse_formula(string $formula, array $uids): array|WP_Error {
	$formula = strtolower(trim($formula));
	$pattern = '~\G\s*(?:(?<number>\d+(?:\.\d+)?)(?![\w.])|(?<key>[a-z]\w*)|\{(?<uid>[0-9a-f-]{36})\}|(?<operator>[-+*/%()]))~';
	$known   = array_flip($uids);
	$tokens  = [];

	for ($offset = 0; $offset < strlen($formula); $offset += strlen($match[0])) {
		if (! preg_match($pattern, $formula, $match, PREG_UNMATCHED_AS_NULL, $offset)) {
			return new WP_Error('formula', sprintf(
				/* translators: %s: the part of a formula that could not be read. */
				__('The formula cannot be read from here on: %s', 'clouds-and-spaceships'),
				trim(substr($formula, $offset))
			));
		}

		if ($match['number'] !== null) {
			$tokens[] = ['type' => 'number', 'value' => $match['number']];
		} elseif ($match['operator'] !== null) {
			$tokens[] = ['type' => 'operator', 'value' => $match['operator']];
		} else {
			$uid = $match['uid'] ?? $uids[$match['key']] ?? '';
			if (! isset($known[$uid])) {
				return new WP_Error('formula', sprintf(
					/* translators: %s: key of a variable. */
					__('There is no number variable with the key “%s”. Formulas can use numbers and number variables.', 'clouds-and-spaceships'),
					$match['key'] ?? $match['uid']
				));
			}
			$tokens[] = ['type' => 'variable', 'value' => $uid];
		}
	}

	return $tokens;
}

/**
 * Writes tokens as a formula.
 *
 * @param array<string, string>|null $keys Keys by UUID, for people. Without
 *                                         them the result is the stored form.
 */
function clouansp_variables_write_formula(array $tokens, ?array $keys = null): string {
	$parts = array_map(
		static fn(array $token): string => $token['type'] === 'variable' ? ($keys[$token['value']] ?? "{{$token['value']}}") : $token['value'],
		$tokens
	);
	return str_replace(['( ', ' )'], ['(', ')'], implode(' ', $parts));
}

/**
 * Calculates tokens, * / % before + - and equal ones from left to right.
 *
 * @param array<string, string> $numbers Values of the number variables, by UUID.
 * @return float|WP_Error Code "formula" if it is written wrong, "no_result" if
 *                        these numbers have no result.
 */
function clouansp_variables_calculate(array $tokens, array $numbers): float|WP_Error {
	$incomplete = new WP_Error('formula', __('The formula is not complete. Check that every operator stands between two numbers and every parenthesis is closed.', 'clouds-and-spaceships'));
	$no_result  = new WP_Error('no_result', __('The formula has no result, because it divides by zero or the number gets too large.', 'clouds-and-spaceships'));

	$values    = [];
	$operators = [];

	// Runs the last operator on the last values. False if there is no result.
	$apply = static function () use (&$values, &$operators): bool {
		$operator = array_pop($operators);
		$right    = array_pop($values);
		if ($operator === 'negate') {
			$values[] = -$right;
			return true;
		}
		$left = array_pop($values);
		if ($right == 0 && in_array($operator, ['/', '%'], true)) {
			return false;
		}
		$values[] = match ($operator) {
			'+' => $left + $right,
			'-' => $left - $right,
			'*' => $left * $right,
			'/' => $left / $right,
			'%' => fmod($left, $right),
		};
		return true;
	};

	$expects_value = true;
	foreach ($tokens as ['type' => $type, 'value' => $value]) {
		if ($type !== 'operator' || $value === '(') {
			if (! $expects_value) {
				return $incomplete;
			}
			if ($value === '(') {
				$operators[] = $value;
			} else {
				$values[]      = (float) ($type === 'variable' ? $numbers[$value] : $value);
				$expects_value = false;
			}
		} elseif ($expects_value) {
			if ($value !== '-') {
				return $incomplete;
			}
			$operators[] = 'negate';
		} elseif ($value === ')') {
			while ($operators && end($operators) !== '(') {
				if (! $apply()) {
					return $no_result;
				}
			}
			if (! $operators) {
				return $incomplete;
			}
			array_pop($operators);
		} else {
			while ($operators && end($operators) !== '(' && CLOUANSP_VARIABLES_OPERATORS[end($operators)] >= CLOUANSP_VARIABLES_OPERATORS[$value]) {
				if (! $apply()) {
					return $no_result;
				}
			}
			$operators[]   = $value;
			$expects_value = true;
		}
	}

	if ($expects_value || in_array('(', $operators, true)) {
		return $incomplete;
	}
	while ($operators) {
		if (! $apply()) {
			return $no_result;
		}
	}

	return is_finite($values[0]) ? $values[0] : $no_result;
}

/**
 * A result as plain digits. Without a fixed number of decimals it gets as many
 * as it needs, up to ten, and without the noise of floating point numbers
 * (0.1 + 0.2 is 0.3).
 */
function clouansp_variables_number_text(float $number, ?int $decimals): string {
	if ($decimals !== null) {
		return number_format($number, $decimals, '.', '');
	}

	$whole_digits = $number == 0 ? 0 : (int) ceil(log10(abs($number)));
	$text         = number_format($number, max(0, min(10, 14 - $whole_digits)), '.', '');
	return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
}
