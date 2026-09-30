<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

/** Eintrag aus dem UID-Register (Datenstandard eCH-0108). */
final class Firma
{
    public function __construct(
        public readonly Uid $uid,
        public readonly string $name,
        public readonly string $rechtsform,
        public readonly string $strasse,
        public readonly string $plz,
        public readonly string $ort,
        public readonly string $kanton,
        /** uidregStatusEnterpriseDetail: 3 definitiv und 4 in Mutation gelten als aktiv */
        public readonly int $status,
        public readonly bool $mwstPflichtig,
    ) {
    }

    public function aktiv(): bool
    {
        return in_array($this->status, [3, 4], true);
    }

    /** @return array<string, string|bool> für JSON-Antworten an das Formular */
    public function alsArray(): array
    {
        return [
            'uid' => $this->uid->formatiert(),
            'name' => $this->name,
            'rechtsform' => $this->rechtsform,
            'strasse' => $this->strasse,
            'plz' => $this->plz,
            'ort' => $this->ort,
            'kanton' => $this->kanton,
            'aktiv' => $this->aktiv(),
            'mwst' => $this->mwstPflichtig,
        ];
    }
}
