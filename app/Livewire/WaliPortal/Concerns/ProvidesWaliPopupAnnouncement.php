<?php

namespace App\Livewire\WaliPortal\Concerns;

use Carbon\CarbonImmutable;

trait ProvidesWaliPopupAnnouncement
{
    protected function getActiveWaliPopupAnnouncement(array $contents): ?array
    {
        if (($contents['wali_popup_announcement_enabled'] ?? '0') !== '1') {
            return null;
        }

        $title = trim((string) ($contents['wali_popup_announcement_title'] ?? ''));
        $message = trim((string) ($contents['wali_popup_announcement_message'] ?? ''));

        if ($title === '' || $message === '') {
            return null;
        }

        $today = CarbonImmutable::today();
        $start = $this->parseWaliAnnouncementDate($contents['wali_popup_announcement_start'] ?? null);
        $end = $this->parseWaliAnnouncementDate($contents['wali_popup_announcement_end'] ?? null);

        if (($start && $today->lt($start)) || ($end && $today->gt($end))) {
            return null;
        }

        $revision = substr(sha1(implode('|', [$title, $message, $start?->toDateString(), $end?->toDateString()])), 0, 16);

        return compact('title', 'message', 'revision');
    }

    private function parseWaliAnnouncementDate(?string $date): ?CarbonImmutable
    {
        if (!$date) {
            return null;
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $date);

            return $parsed instanceof CarbonImmutable ? $parsed : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
