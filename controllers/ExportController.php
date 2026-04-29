<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Mpdf\Mpdf;
use app\models\Tool;
use app\models\ToolUsage;
use app\models\Recommendation;

class ExportController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [['allow' => true, 'roles' => ['@']]],
            ],
        ];
    }

    protected function workshopScope(): ?int
    {
        $user = Yii::$app->user->identity;
        return $user->isAdmin() ? null : (int) $user->workshop_id;
    }

    // ============ XLSX ============

    public function actionToolsXlsx()
    {
        $q = Tool::find()->with(['category', 'workshop']);
        $scope = $this->workshopScope();
        if ($scope !== null) $q->andWhere(['workshop_id' => $scope]);
        $tools = $q->all();
        $sheet = new Spreadsheet();
        $s = $sheet->getActiveSheet();
        $s->setTitle('Инструмент');

        $headers = ['ID', 'Название', 'Инв. номер', 'Категория', 'Цех', 'Статус'];
        $s->fromArray($headers, null, 'A1');
        $this->styleHeader($s, 'A1:F1');

        $row = 2;
        foreach ($tools as $t) {
            $s->fromArray([
                $t->id, $t->name, $t->code,
                $t->category?->name ?? '—',
                $t->workshop?->name ?? '—',
                $t->getStatusLabel(),
            ], null, "A{$row}");
            $row++;
        }
        foreach (range('A', 'F') as $col) $s->getColumnDimension($col)->setAutoSize(true);

        return $this->streamXlsx($sheet, 'tools');
    }

    public function actionUsagesXlsx()
    {
        $q = ToolUsage::find()->with(['tool', 'user'])->orderBy(['tool_usage.issued_at' => SORT_DESC]);
        $scope = $this->workshopScope();
        if ($scope !== null) {
            $q->joinWith('tool AS t', false)->andWhere(['t.workshop_id' => $scope]);
        }
        $usages = $q->all();
        $sheet = new Spreadsheet();
        $s = $sheet->getActiveSheet();
        $s->setTitle('Выдачи');

        $s->fromArray(['ID', 'Инструмент', 'Код', 'Работник', 'Выдан', 'Срок возврата', 'Возвращён', 'Длительность (ч)', 'Примечание'], null, 'A1');
        $this->styleHeader($s, 'A1:I1');

        $row = 2;
        foreach ($usages as $u) {
            $s->fromArray([
                $u->id,
                $u->tool?->name,
                $u->tool?->code,
                $u->user?->name,
                $u->issued_at,
                $u->expected_return_at ?? '—',
                $u->returned_at ?? '—',
                $u->getDurationHours() ?? '—',
                $u->notes,
            ], null, "A{$row}");
            $row++;
        }
        foreach (range('A', 'I') as $col) $s->getColumnDimension($col)->setAutoSize(true);

        return $this->streamXlsx($sheet, 'usages');
    }

    public function actionRecsXlsx()
    {
        $q = Recommendation::find()->with('tool')->orderBy(['recommendation.created_at' => SORT_DESC]);
        $scope = $this->workshopScope();
        if ($scope !== null) {
            $q->joinWith('tool AS t', false)->andWhere(['t.workshop_id' => $scope]);
        }
        $recs = $q->all();
        $sheet = new Spreadsheet();
        $s = $sheet->getActiveSheet();
        $s->setTitle('Рекомендации');

        $s->fromArray(['ID', 'Инструмент', 'Сообщение', 'Уровень', 'Решено', 'Создано'], null, 'A1');
        $this->styleHeader($s, 'A1:F1');

        $row = 2;
        foreach ($recs as $r) {
            $s->fromArray([
                $r->id, $r->tool?->name, $r->message,
                $r->getSeverityLabel(),
                $r->is_resolved ? 'Да' : 'Нет',
                $r->created_at,
            ], null, "A{$row}");
            $row++;
        }
        foreach (range('A', 'F') as $col) $s->getColumnDimension($col)->setAutoSize(true);

        return $this->streamXlsx($sheet, 'recommendations');
    }

    // ============ PDF ============

    public function actionToolsPdf()
    {
        $q = Tool::find()->with(['category', 'workshop']);
        $scope = $this->workshopScope();
        if ($scope !== null) $q->andWhere(['workshop_id' => $scope]);
        $tools = $q->all();
        $html = $this->renderPartial('@app/views/export/tools_pdf', compact('tools'));
        return $this->streamPdf($html, 'tools.pdf');
    }

    public function actionUsagesPdf()
    {
        $q = ToolUsage::find()->with(['tool', 'user'])->orderBy(['tool_usage.issued_at' => SORT_DESC])->limit(500);
        $scope = $this->workshopScope();
        if ($scope !== null) {
            $q->joinWith('tool AS t', false)->andWhere(['t.workshop_id' => $scope]);
        }
        $usages = $q->all();
        $html = $this->renderPartial('@app/views/export/usages_pdf', compact('usages'));
        return $this->streamPdf($html, 'usages.pdf');
    }

    // ============ helpers ============

    protected function streamXlsx(Spreadsheet $sheet, string $name)
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        (new Xlsx($sheet))->save($tmp);
        Yii::$app->response->sendFile($tmp, $name . '_' . date('Ymd_His') . '.xlsx', ['mimeType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
            ->on(\yii\web\Response::EVENT_AFTER_SEND, fn() => @unlink($tmp));
        return Yii::$app->response;
    }

    protected function streamPdf(string $html, string $filename)
    {
        $mpdf = new Mpdf([
            'default_font' => 'dejavusans',
            'tempDir'      => Yii::getAlias('@runtime/mpdf'),
            'format'       => 'A4',
            'orientation'  => 'L',
        ]);
        if (!is_dir(Yii::getAlias('@runtime/mpdf'))) mkdir(Yii::getAlias('@runtime/mpdf'), 0777, true);
        $mpdf->WriteHTML($html);
        Yii::$app->response->format = \yii\web\Response::FORMAT_RAW;
        Yii::$app->response->headers->set('Content-Type', 'application/pdf');
        Yii::$app->response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');
        return $mpdf->Output($filename, 'S');
    }

    protected function styleHeader($sheet, string $range): void
    {
        $style = $sheet->getStyle($range);
        $style->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1E40AF');
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }
}
