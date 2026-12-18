<?php

namespace App\Console\Commands;

use App\Models\OrderItem;
use App\Notifications\ReturnReminderNotification;
use Illuminate\Console\Command;

class SendReturnReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reminders:send';


    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send book return reminders';

    /**
     * Execute the console command.
     */
    public function handle()
    {
          $tomorrow = now()->addDay()->toDateString();

        $items = OrderItem::whereHas('order', function ($query) {
                $query->where('status', 'received');
            })
            ->whereDate('return_date', $tomorrow)
            ->whereNull('reminded_at')
            ->with('order.user')
            ->get();

        foreach ($items as $item) {

            $borrower = $item->order->user;

            if ($borrower) {

                $borrower->notify(
                    new ReturnReminderNotification($item)
                );

                $item->update([
                    'reminded_at' => now()
                ]);
            }
        }

        $this->info('Return reminders sent successfully.');

        return Command::SUCCESS;
    }
}
