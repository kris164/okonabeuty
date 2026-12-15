<?php
declare(strict_types=1);

namespace Misseye;

use RuntimeException;

function defaultOffer(): array
{
    return [
        'revision' => 0,
        'prices' => array_fill_keys(array_column(services(), 'id'), ['amount' => null, 'mode' => 'fixed']),
    ];
}

function validateOffer(mixed $offer): void
{
    if (!is_array($offer) || count($offer) !== 2 || !is_int($offer['revision'] ?? null) || $offer['revision'] < 0
        || !is_array($offer['prices'] ?? null)) {
        throw new RuntimeException('Invalid offer settings.');
    }
    $ids = array_column(services(), 'id');
    $priceIds = array_keys($offer['prices']);
    $missing = array_values(array_diff($ids, $priceIds));
    if (array_diff($priceIds, $ids) !== [] || ($missing !== [] && $missing !== ['smp-4'])) {
        throw new RuntimeException('Incomplete service prices.');
    }
    foreach ($ids as $id) {
        if (array_key_exists($id, $offer['prices'])) {
            validatePrice($offer['prices'][$id]);
        }
    }
}

function validatePrice(mixed $price): void
{
    if (!is_array($price) || count($price) !== 2 || !array_key_exists('amount', $price)
        || ($price['amount'] !== null && (!is_int($price['amount']) || $price['amount'] < 0 || $price['amount'] > 10000000))
        || !in_array($price['mode'] ?? null, ['fixed', 'from'], true)) {
        throw new RuntimeException('Invalid service price.');
    }
}

function priceLabel(array $price): string
{
    return $price['amount'] === null ? 'Cena do ustalenia'
        : ($price['mode'] === 'from' ? 'od ' : '') . number_format($price['amount'] / 100, 2, ',', ' ') . ' zł';
}

function offerPrice(array $offer, string $service): array
{
    return $offer['prices'][$service] ?? ['amount' => null, 'mode' => 'fixed'];
}

function appointmentPrice(array $service): array
{
    return $service['isConsultation']
        ? ['amount' => 0, 'mode' => 'fixed']
        : ['amount' => null, 'mode' => 'fixed'];
}

function publicPriceLabel(array $service): string
{
    if ($service['isConsultation']) {
        return 'Bezpłatna konsultacja';
    }
    return $service['isTreatmentSession']
        ? 'Cena ustalana podczas konsultacji'
        : 'Cena do uzgodnienia przed wizytą';
}

function offerCatalog(array $data): array
{
    $offer = $data['offer'] ?? defaultOffer();
    return [
        'services' => array_map(static fn ($service) => [
            ...$service, 'price' => offerPrice($offer, $service['id']),
            'priceLabel' => publicPriceLabel($service),
        ], services()),
        'specialists' => specialists(), 'offer' => $offer,
    ];
}

function visitLocation(string $service): array
{
    $details = serviceFor($service);
    return ['key' => 'misseye', 'label' => $details['location']];
}
