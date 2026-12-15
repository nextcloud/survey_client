<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Survey_Client\Tests\unit\AuditLog;

use OCA\Survey_Client\AuditLog\Operation;
use Test\TestCase;

class OperationTest extends TestCase {
	public function testOperationIdsMatchServerFormat(): void {
		foreach (Operation::cases() as $operation) {
			$this->assertMatchesRegularExpression('/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/', $operation->value);
		}
	}

	public function testEventCarriesMessageParametersAndOperation(): void {
		$event = Operation::MonthlyReportDisabled->event('Monthly report disabled (never: %s)', ['never' => 'yes']);

		$this->assertSame('Monthly report disabled (never: %s)', $event->getLogMessage());
		$this->assertSame(['never' => 'yes'], $event->getParameters());
		$this->assertSame('survey_client.monthly_report.disabled', $event->getOperation());
	}

	public function testNullParameterBecomesEmptyString(): void {
		$event = Operation::MonthlyReportDisabled->event('Monthly report disabled (never: %s)', ['never' => null]);

		$this->assertSame(['never' => ''], $event->getParameters());
	}
}
