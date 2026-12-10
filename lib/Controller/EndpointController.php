<?php

declare(strict_types=1);
/**
 * SPDX-FileCopyrightText: 2016-2024 Nextcloud GmbH and Nextcloud contributors
 * SPDX-FileCopyrightText: 2016 ownCloud, Inc.
 * SPDX-License-Identifier: AGPL-3.0-only
 */

namespace OCA\Survey_Client\Controller;

use OCA\Survey_Client\AuditLog\Operation;
use OCA\Survey_Client\BackgroundJobs\AdminNotification;
use OCA\Survey_Client\BackgroundJobs\MonthlyReport;
use OCA\Survey_Client\Collector;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCSController;
use OCP\AppFramework\Services\IAppConfig;
use OCP\BackgroundJob\IJobList;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IRequest;
use OCP\Notification\IManager;

class EndpointController extends OCSController {
	public function __construct(
		string $appName,
		IRequest $request,
		protected Collector $collector,
		protected IJobList $jobList,
		protected IManager $manager,
		protected IAppConfig $appConfig,
		protected IEventDispatcher $eventDispatcher,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * @return DataResponse
	 */
	public function enableMonthly(): DataResponse {
		$this->jobList->add(MonthlyReport::class);
		$this->appConfig->deleteAppValue('never_again');

		$notification = $this->manager->createNotification();
		$notification->setApp('survey_client');
		$this->manager->markProcessed($notification);
		$this->eventDispatcher->dispatchTyped(Operation::MonthlyReportEnabled->event('Monthly usage survey report was enabled'));

		return new DataResponse();
	}

	/**
	 * @return DataResponse
	 */
	public function disableMonthly(bool $never = false): DataResponse {
		$this->jobList->remove(MonthlyReport::class);
		if ($never) {
			$this->jobList->remove(AdminNotification::class);
			$this->appConfig->setAppValueBool('never_again', true);
		}

		$notification = $this->manager->createNotification();
		$notification->setApp('survey_client');
		$this->manager->markProcessed($notification);
		$this->eventDispatcher->dispatchTyped(Operation::MonthlyReportDisabled->event(
			'Monthly usage survey report was disabled (never ask again: %s)',
			['never' => $never ? 'yes' : 'no'],
		));

		return new DataResponse();
	}

	/**
	 * @return DataResponse
	 */
	public function sendReport(): DataResponse {
		$response = $this->collector->sendReport();
		if ($response->getStatus() === Http::STATUS_OK) {
			$this->eventDispatcher->dispatchTyped(Operation::ReportSent->event('Usage survey report was sent'));
		}
		return $response;
	}
}
