<?php
$base = dirname(__DIR__, 2);
require $base.'/vendor/autoload.php';
$app = require $base.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$p = App\Models\YudisiumPeriod::where('slug','yudisium-tahun-2026-angkatan-84-periode-4')->first();
if (!$p) { echo "NOT_FOUND\n"; exit(1); }
echo "ID={$p->id}\nNAME={$p->name}\nACTIVE=".($p->is_active?'1':'0')."\nPART=".$p->participants()->count()."\nREC=".$p->recipients()->count()."\nCAT=".$p->categories()->count()."\n";
foreach ($p->participants()->selectRaw('study_program, count(*) c')->groupBy('study_program')->orderBy('study_program')->get() as $r) {
  echo "PRODI {$r->study_program}={$r->c}\n";
}
