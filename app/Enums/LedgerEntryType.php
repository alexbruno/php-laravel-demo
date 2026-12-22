<?php

namespace App\Enums;

enum LedgerEntryType: string
{
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case Adjustment = 'adjustment';

    /**
     * The sign applied to the account balance for this entry type.
     */
    public function direction(): int
    {
        return match ($this) {
            self::Deposit, self::TransferIn => 1,
            self::Withdrawal, self::TransferOut => -1,
            self::Adjustment => 0,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Deposit',
            self::Withdrawal => 'Withdrawal',
            self::TransferIn => 'Transfer in',
            self::TransferOut => 'Transfer out',
            self::Adjustment => 'Adjustment',
        };
    }
}
