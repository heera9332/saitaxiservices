import { Select, SelectTrigger, SelectValue, SelectContent, SelectItem } from '@/components/ui/select';
import {
    flexRender,
    getCoreRowModel,
    useReactTable,
    type ColumnDef,
    type PaginationState,
    type OnChangeFn,
} from '@tanstack/react-table';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';

export type Listing<T> = { data: T[]; meta: { total: number } };

type DataTableProps<T> = {
    label: string;
    placeholder: string;
    columns: ColumnDef<T>[];
    result: Listing<T>;
    pagination: PaginationState;
    onPaginationChange: OnChangeFn<PaginationState>;
    search: string;
    onSearch: (value: string) => void;
};

export function DataTable<T extends { id: number }>({
    label,
    placeholder,
    columns,
    result,
    pagination,
    onPaginationChange,
    search,
    onSearch,
}: DataTableProps<T>) {
    const table = useReactTable({
        columns,
        data: result.data,
        getRowId: (row) => String(row.id),
        getCoreRowModel: getCoreRowModel(),
        manualPagination: true,
        rowCount: result.meta.total,
        state: { pagination },
        onPaginationChange,
    });
    const start = pagination.pageIndex * pagination.pageSize;
    return (
        <Card className="min-w-0 overflow-hidden">
            <form
                key={search}
                className="flex flex-wrap items-center gap-2 border-b p-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    onSearch(String(new FormData(event.currentTarget).get('search')).trim());
                }}
            >
                <Input
                    className="min-w-40 max-w-sm flex-1"
                    type="search"
                    name="search"
                    aria-label={'Search ' + label}
                    placeholder={placeholder}
                    defaultValue={search}
                />
                <Button>Search</Button>
                {search && (
                    <Button type="button" variant="ghost" onClick={() => onSearch('')}>
                        Clear
                    </Button>
                )}
            </form>
            <Table aria-label={label}>
                <TableHeader className="bg-muted/50">
                    {table.getHeaderGroups().map((group) => (
                        <TableRow key={group.id}>
                            {group.headers.map((header) => (
                                <TableHead key={header.id} className="px-4">
                                    {flexRender(header.column.columnDef.header, header.getContext())}
                                </TableHead>
                            ))}
                        </TableRow>
                    ))}
                </TableHeader>
                <TableBody>
                    {table.getRowModel().rows.map((row) => (
                        <TableRow key={row.id}>
                            {row.getVisibleCells().map((cell) => (
                                <TableCell key={cell.id} className="px-4 py-3">
                                    {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                </TableCell>
                            ))}
                        </TableRow>
                    ))}
                    {!result.data.length && (
                        <TableRow>
                            <TableCell colSpan={columns.length} className="h-28 text-center text-muted-foreground">
                                No {search && 'matching '}
                                {label} found.
                            </TableCell>
                        </TableRow>
                    )}
                </TableBody>
            </Table>
            <div className="flex flex-wrap items-center gap-3 border-t p-4 text-sm">
                <span className="mr-auto tabular-nums text-muted-foreground" aria-live="polite">
                    {result.data.length ? start + 1 : 0}–{start + result.data.length} of {result.meta.total}
                </span>
                <label className="flex items-center gap-2">
                    Rows
                    <Select
                        value={String(pagination.pageSize)}
                        onValueChange={(value) => onPaginationChange({ pageIndex: 0, pageSize: Number(value) })}
                    >
                        <SelectTrigger size="sm" aria-label="Rows per page">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {[6, 10, 20, 50, 100].map((size) => (
                                <SelectItem key={size} value={String(size)}>
                                    {size}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </label>
                <div className="flex items-center gap-2">
                    <Button
                        size="sm"
                        variant="outline"
                        disabled={!table.getCanPreviousPage()}
                        onClick={() => table.previousPage()}
                    >
                        Previous
                    </Button>
                    <span className="tabular-nums">
                        {pagination.pageIndex + 1} / {Math.max(1, table.getPageCount())}
                    </span>
                    <Button
                        size="sm"
                        variant="outline"
                        disabled={!table.getCanNextPage()}
                        onClick={() => table.nextPage()}
                    >
                        Next
                    </Button>
                </div>
            </div>
        </Card>
    );
}
