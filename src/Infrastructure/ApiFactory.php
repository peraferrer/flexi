<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Api;
use App\Application\Booking\BookRoom;
use App\Application\Booking\CancelBooking;
use App\Application\Booking\GetBooking;
use App\Application\Booking\PayBooking;
use App\Application\Customer\RegisterCustomer;
use App\Application\Notification\FlushNotifications;
use App\Application\Notification\QueueBookingNotifications;
use App\Application\Port\Notifier;
use App\Application\Port\PaymentGateway;
use App\Application\Room\RegisterRoom;
use App\Domain\Booking\Specification\SlotIsAvailable;
use App\Domain\Customer\PlanCode;
use App\Domain\Plan\Cancellation\NoFee;
use App\Domain\Plan\Cancellation\NoticeBasedFee;
use App\Domain\Plan\Plan;
use App\Domain\Plan\Pricing\IncludedHours;
use App\Domain\Plan\Pricing\ListPrice;
use App\Domain\Plan\Pricing\PercentageDiscount;
use App\Infrastructure\Catalog\InMemoryPlanCatalog;
use App\Infrastructure\Event\InMemoryDomainEventPublisher;
use App\Infrastructure\Notification\InMemoryNotificationOutbox;
use App\Infrastructure\Notification\MailerNotifier;
use App\Infrastructure\Notification\MissingNotifier;
use App\Infrastructure\Payment\MissingPaymentGateway;
use App\Infrastructure\Payment\PayFlowPaymentGateway;
use App\Infrastructure\Persistence\InMemoryBookingRepository;
use App\Infrastructure\Persistence\InMemoryCustomerRepository;
use App\Infrastructure\Persistence\InMemoryRoomRepository;
use InvalidArgumentException;
use Mailer\Mailer;
use PayFlow\PayFlowClient;

/**
 * Composition Root (D27): the only place that knows concrete implementations.
 */
final class ApiFactory
{
    /**
     * External dependencies the caller may inject: the PayFlow and Mailer clients (D81).
     *
     * @var list<string>
     */
    private const array KNOWN_DEPENDENCIES = ['payments', 'mailer'];

    /**
     * @param  array<string, mixed>  $deps
     */
    public static function create(array $deps = []): Api
    {
        self::rejectUnknown($deps);

        $rooms = new InMemoryRoomRepository;
        $customers = new InMemoryCustomerRepository;
        $bookings = new InMemoryBookingRepository;
        $plans = self::plans($bookings);
        $outbox = new InMemoryNotificationOutbox;
        $events = new InMemoryDomainEventPublisher(new QueueBookingNotifications($outbox));

        return new Api(
            new RegisterRoom($rooms),
            new RegisterCustomer($customers, $plans),
            new BookRoom(
                $bookings,
                $rooms,
                $customers,
                new SlotIsAvailable($bookings),
                $plans,
                $events,
            ),
            new GetBooking($bookings),
            new CancelBooking($bookings, $customers, $plans, $events),
            new PayBooking($bookings, self::payments($deps['payments'] ?? null), $events),
            new FlushNotifications($outbox, self::notifier($deps['mailer'] ?? null)),
        );
    }

    /**
     * Without 'payments', charging fails loudly: steps 1 and 2 do not need it (D83).
     */
    private static function payments(mixed $client): PaymentGateway
    {
        return match (true) {
            $client === null => new MissingPaymentGateway,
            $client instanceof PayFlowClient => new PayFlowPaymentGateway($client),
            default => throw new InvalidArgumentException(sprintf('Dependency "payments" must be a %s.', PayFlowClient::class)),
        };
    }

    /**
     * Without 'mailer', delivering fails loudly: steps 1 and 2 do not need it (D83).
     */
    private static function notifier(mixed $mailer): Notifier
    {
        return match (true) {
            $mailer === null => new MissingNotifier,
            $mailer instanceof Mailer => new MailerNotifier($mailer),
            default => throw new InvalidArgumentException(sprintf('Dependency "mailer" must be a %s.', Mailer::class)),
        };
    }

    /**
     * Plans offered by the business: each one composes parametrized strategies (D79).
     * Adding a plan is registering a line here; no existing class changes.
     */
    private static function plans(InMemoryBookingRepository $bookings): InMemoryPlanCatalog
    {
        return new InMemoryPlanCatalog(
            new Plan(PlanCode::fromString('basic'), new ListPrice, new NoticeBasedFee(24, 50)),
            new Plan(PlanCode::fromString('pro'), new PercentageDiscount(15), new NoticeBasedFee(2, 25)),
            new Plan(PlanCode::fromString('enterprise'), new IncludedHours($bookings, 10, 10), new NoFee),
        );
    }

    /**
     * Fail fast on typos such as 'payment' instead of 'payments' (D64).
     *
     * @param  array<string, mixed>  $deps
     */
    private static function rejectUnknown(array $deps): void
    {
        $unknown = array_diff(array_keys($deps), self::KNOWN_DEPENDENCIES);

        if ($unknown !== []) {
            throw new InvalidArgumentException(sprintf('Unknown dependencies: %s.', implode(', ', $unknown)));
        }
    }
}
