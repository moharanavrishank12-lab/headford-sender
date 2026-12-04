<?php
require __DIR__.'/boot.php'; require __DIR__.'/FakeGmail.php';
use App\Services\Alerts; use App\Models\Account;
$g = new FakeGmail(); app()->instance(App\Services\GmailClient::class, $g);
Account::create(['email' => 'sam@headfordecomm.com', 'from_name' => 'Sam', 'status' => 'active']);
config(['sender.report_from' => null, 'sender.report_email' => 'jiten.headford@gmail.com']);
Alerts::raise('a1', 'pehli dikkat');
ok(count($g->sent) === 0, 'REPORT_FROM khaali: cold ID se alert email nahi');
config(['sender.report_from' => 'jiten@headfordcommerce.com']);
Alerts::raise('a2', 'ID ruki: bounce 4%');
ok(count($g->sent) === 1 && $g->sent[0]['user'] === 'jiten@headfordcommerce.com', 'alert jiten@headfordcommerce.com se gaya');
ok(str_contains($g->sent[0]['raw'], 'To: jiten.headford@gmail.com') && str_contains($g->sent[0]['raw'], 'ID ruki'), 'alert jiten.headford@gmail.com par, dikkat ke saath');
Alerts::raise('a2', 'ID ruki: bounce 4%');
ok(count($g->sent) === 1, 'wahi dikkat dobara: dobara email nahi');
ok(Alerts::fromEmail() === 'jiten@headfordcommerce.com', 'roz ki report bhi jiten@ se');
$g->failNext = 'Google down'; Alerts::raise('a3', 'teesri');
ok(isset(Alerts::all()['a3']), 'email fail ho to bhi alert dashboard par');
$real = new App\Services\GmailClient();
config(['sender.report_from' => 'jiten@headfordcommerce.com']);
try { $real->token('random@headfordcommerce.com'); ok(false, 'x'); } catch (Throwable $e) { ok(str_contains($e->getMessage(), 'sending list'), 'list se bahar ki ID: access mana'); }
try { $real->token('jiten@headfordcommerce.com'); ok(true, 'REPORT_FROM ID guard se paar'); } catch (Throwable $e) { ok(! str_contains($e->getMessage(), 'sending list'), 'REPORT_FROM ID guard se paar (aage sirf Google ki chaabi chahiye)'); }
done();
