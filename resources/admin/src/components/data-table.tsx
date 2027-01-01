import type { ReactNode } from 'react';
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
import { Skeleton } from '@/components/ui/skeleton';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';

export type Listing<T> = { data: T[]; meta: { total: number } };

type DataTableProps<T> = {
    renderTile?: (item: T) => ReactNode;
    label: string;
    placeholder: string;
    columns: ColumnDef<T>[];
    result: Listing<T> | undefined;
    loading: boolean;
    pagination: PaginationState;
    onPaginationChange: OnChangeFn<PaginationState>;
    search: string;
    onSearch: (value: string) => void;
};

export function DataTable<T extends { id: number }>({
    renderTile,
    label,
    placeholder,
    columns,
    result,
    loading,
    pagination,
    onPaginationChange,
    search,
    onSearch,
}: DataTableProps<T>) {
    const rows = result?.data ?? [];
    const total = result?.meta.total ?? 0;
    const table = useReactTable({
        columns,
        data: rows,
        getRowId: (row) => String(row.id),
        getCoreRowModel: getCoreRowModel(),
        manualPagination: true,
        rowCount: total,
        state: { pagination },
        onPaginationChange,
    });
    const start = pagination.pageIndex * pagination.pageSize;
    return (
        <Card className="min-w-0 overflow-hidden">
            <div className="flex flex-wrap items-center gap-2 border-b p-4">
                <Input
                    className="min-w-40 max-w-sm flex-1"
                    type="search"
                    name="search"
                    aria-label={'Search ' + label}
                    placeholder={placeholder}
                    value={search}
                    onChange={(event) => onSearch(event.currentTarget.value)}
                />
                {search && (
                    <Button type="button" variant="ghost" onClick={() => onSearch('')}>
                        Clear
                    </Button>
                )}
            </div>
            {renderTile && (loading || rows.length > 0) ? (
                <div
                    aria-busy={loading}
                    aria-label={label}
                    className="grid grid-cols-2 gap-3 p-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5"
                >
                    {loading
                        ? Array.from({ length: Math.min(10, pagination.pageSize) }, (_, index) => (
                              <Skeleton key={index} className="aspect-square motion-reduce:animate-none" />
                          ))
                        : table.getRowModel().rows.map((row) => (
                              <div key={row.id} className="min-w-0">
                                  {renderTile(row.original)}
                              </div>
                          ))}
                </div>
            ) : (
                <Table aria-label={label} aria-busy={loading}>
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
                        {loading
                            ? Array.from({ length: Math.min(6, pagination.pageSize) }, (_, index) => (
                                  <TableRow key={index} aria-hidden="true">
                                      {table.getVisibleLeafColumns().map((column) => (
                                          <TableCell key={column.id} className="px-4 py-5">
                                              <Skeleton className="h-4 w-full max-w-32 motion-reduce:animate-none" />
                                          </TableCell>
                                      ))}
                                  </TableRow>
                              ))
                            : table.getRowModel().rows.map((row) => (
                                  <TableRow key={row.id}>
                                      {row.getVisibleCells().map((cell) => (
                                          <TableCell key={cell.id} className="px-4 py-3">
                                              {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                          </TableCell>
                                      ))}
                                  </TableRow>
                              ))}
                        {!loading && !rows.length && (
                            <TableRow>
                                <TableCell colSpan={columns.length} className="h-28 text-center text-muted-foreground">
                                    {result
                                        ? `No ${search.trim() ? 'matching ' : ''}${label} found.`
                                        : `Could not load ${label}.`}
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            )}
            <div className="flex flex-wrap items-center gap-3 border-t p-4 text-sm">
                <span className="mr-auto tabular-nums text-muted-foreground" aria-live="polite">
                    {loading
                        ? `Loading ${label}…`
                        : result && `${rows.length ? start + 1 : 0}–${start + rows.length} of ${total}`}
                </span>
                <label className="flex items-center gap-2">
                    Rows
                    <Select
                        disabled={loading}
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
                        disabled={loading || !table.getCanPreviousPage()}
                        onClick={() => table.previousPage()}
                    >
                        Previous
                    </Button>
                    {loading ? (
                        <Skeleton className="h-4 w-10 motion-reduce:animate-none" />
                    ) : (
                        <span className="tabular-nums">
                            {pagination.pageIndex + 1} / {Math.max(1, table.getPageCount())}
                        </span>
                    )}
                    <Button
                        size="sm"
                        variant="outline"
                        disabled={loading || !table.getCanNextPage()}
                        onClick={() => table.nextPage()}
                    >
                        Next
                    </Button>
                </div>
            </div>
        </Card>
    );
}
