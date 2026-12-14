@props([
    'transaction',
    'accent' => 'blue',
    'placeholder' => 'Tulis pesan atau kirim bukti transaksi...',
    'counterpartyName' => null,
])

<livewire:transaction-chat
    :transaction="$transaction"
    :accent="$accent"
    :placeholder="$placeholder"
    :counterparty-name="$counterpartyName"
/>
