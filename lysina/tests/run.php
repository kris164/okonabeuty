<?php
declare(strict_types=1);

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'booking.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$services = \Misseye\services();
$serviceIds = ['smp', 'brwi', 'smp-1', 'smp-2', 'smp-3', 'smp-4', 'henna', 'pm-zabieg'];
check(array_column($services, 'id') === $serviceIds, 'MissEye service catalog is incomplete or contains unrelated services.');
check(array_column(\Misseye\specialists(), 'id') === ['misseye-1'], 'The fork must contain only the MissEye calendar.');
check(count(array_filter($services, static fn (array $service): bool => $service['specialistId'] !== 'misseye-1')) === 0,
    'Every service must belong to MissEye.');
check(array_column(array_filter($services, static fn (array $service): bool => $service['isConsultation']), 'id') === ['smp', 'brwi'],
    'Both consultation types must be free.');
$sessions = array_filter($services, static fn (array $service): bool => $service['isTreatmentSession']);
check(array_column($sessions, 'minutes') === [150, 150, 150, 150, 150],
    'Treatment sessions must fit the 2–3 hour appointment range.');
check(array_column($sessions, 'reservedMinutes') === [180, 180, 180, 180, 180],
    'Treatment sessions must reserve three hours in the calendar.');

$offer = \Misseye\defaultOffer();
check(array_keys($offer['prices']) === $serviceIds, 'Offer prices must match the MissEye catalog.');
\Misseye\validateOffer($offer);
check(array_keys($offer) === ['revision', 'prices'], 'The MissEye offer must not include unrelated weekly location settings.');
$legacyOffer = $offer;
unset($legacyOffer['prices']['smp-4']);
\Misseye\validateOffer($legacyOffer);
check(\Misseye\offerPrice($legacyOffer, 'smp-4') === ['amount' => null, 'mode' => 'fixed'],
    'Existing offers must gain a default price for the new fourth session.');
check(\Misseye\appointmentPrice($services[0]) === ['amount' => 0, 'mode' => 'fixed']
    && \Misseye\appointmentPrice($services[1]) === ['amount' => 0, 'mode' => 'fixed']
    && \Misseye\appointmentPrice($services[2]) === ['amount' => null, 'mode' => 'fixed'],
    'Consultations must be free while treatment prices remain unset until consultation.');
check(\Misseye\publicPriceLabel($services[0]) === 'Bezpłatna konsultacja'
    && \Misseye\publicPriceLabel($services[1]) === 'Bezpłatna konsultacja'
    && \Misseye\publicPriceLabel($services[2]) === 'Cena ustalana podczas konsultacji'
    && \Misseye\publicPriceLabel($services[6]) === 'Cena do uzgodnienia przed wizytą',
    'Public pricing must remain limited to the free consultation and consult-set treatment price.');
check(\Misseye\visitLocation('smp')['label'] === \Misseye\SERVICE_AREA,
    'MissEye appointments must keep their manager-confirmed location.');
foreach (['Września', 'Poznań', 'Środa Wielkopolska', 'Gniezno', 'Słupca', 'Wielkopolska'] as $area) {
    check(str_contains(\Misseye\visitLocation('smp')['label'], $area), 'The service area must include ' . $area . '.');
}

try {
    \Misseye\serviceFor('nails');
    throw new RuntimeException('An unrelated service was accepted.');
} catch (\Misseye\HttpError $error) {
    check($error->status === 400, 'Unknown services must be rejected as invalid input.');
}

echo "OK: isolated MissEye catalog and offer.\n";
