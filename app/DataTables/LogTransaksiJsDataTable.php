<?php

namespace App\DataTables;

use App\Models\transaksijs;
use App\Support\Wib;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class LogTransaksiJsDataTable extends DataTable
{
    // Built-in ?action=excel|csv|pdf|print exports load every row into memory (OOM at 128M); use the streamed export routes instead.
    protected array $actions = [];

    /**
     * Build DataTable class.
     *
     * @param  QueryBuilder  $query  Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->editColumn('created_at', fn (transaksijs $transaksijs) => Wib::format($transaksijs->created_at))
            ->addColumn('customer', function (transaksijs $transaksijs) {
                return $transaksijs->customer?->nama;
            })
            ->addColumn('alamat', function (transaksijs $transaksijs) {
                return $transaksijs->customer?->alamat_customer;
            })
            ->addColumn('kecamatan', function (transaksijs $transaksijs) {
                return $transaksijs->kecamatan?->nama_kecamatan;
            })
            ->addColumn('jenis_sampah', function (transaksijs $transaksijs) {
                return $transaksijs->produkjs?->judul_js;
            })
            ->addColumn('status', function (transaksijs $data) {
                $status = $data->status_js;

                return view('transaksijs.status', compact('status'));
            })
            // Amounts are stored as varchar; sort them as numbers, not text.
            ->orderColumn('jumlah_js', 'CAST(transaksijs.jumlah_js AS DECIMAL(20,4)) $1')
            ->orderColumn('harga_js', 'CAST(transaksijs.harga_js AS DECIMAL(20,4)) $1')
            ->orderColumn('total_js', 'CAST(transaksijs.total_js AS DECIMAL(20,4)) $1')
            ->orderColumn('created_at', 'transaksijs.created_at $1, transaksijs.id_transaksijs $1')
            ->setRowId('id_transaksijs');
    }

    /**
     * Get query source of dataTable.
     */
    public function query(transaksijs $model): QueryBuilder
    {
        // Default order (Tanggal desc) lives in html() so the column headers can re-sort.
        $query = $model->newQuery()
            ->select('transaksijs.*')
            ->with(['kecamatan', 'customer', 'produkjs']);

        if (auth()->user()->role != 'superadmin') {
            $query->where('transaksijs.id_kc_js', auth()->user()->id_kecamatan_user);
        }

        return $query;
    }

    /**
     * Optional method if you want to use html builder.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('transaksijs-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->orderBy(9, 'desc')
                // ->dom('Bfrtip')
            ->selectStyleSingle();
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        return [
            Column::make('id_transaksijs')->title('ID'),
            Column::make('customer')->name('customer.nama')->defaultContent('-')->title('Customer'),
            Column::make('kecamatan')->name('kecamatan.nama_kecamatan')->defaultContent('-')->title('Kecamatan'),
            Column::make('alamat')->name('customer.alamat_customer')->title('Alamat')->defaultContent('-'),
            Column::make('jenis_sampah')->name('produkjs.judul_js')->defaultContent('-')->title('Jenis Sampah'),
            Column::make('satuan_js')->title('Satuan'),
            Column::make('jumlah_js')->title('Jumlah'),
            Column::make('harga_js')->title('Harga'),
            Column::make('total_js')->title('Total'),
            Column::make('created_at')->title('Tanggal'),
            Column::make('status')->name('status_js')->title('Status'),
        ];
    }

    /**
     * Get filename for export.
     */
    protected function filename(): string
    {
        return 'LogTransaksiJs_'.date('YmdHis');
    }
}
