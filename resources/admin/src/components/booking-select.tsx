import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

type BookingSelectProps = {
    id: string;
    value: string;
    options: { value: string; label: string }[];
    onChange: (value: string) => void;
};

export function BookingSelect({ id, value, options, onChange }: BookingSelectProps) {
    return (
        <Select value={value} onValueChange={onChange} disabled={!options.length}>
            <SelectTrigger id={id} className="h-10 w-full min-w-0 [&_[data-slot=select-value]]:truncate">
                <SelectValue placeholder="Select a car" />
            </SelectTrigger>
            <SelectContent position="popper" className="max-w-[calc(100vw-2rem)]">
                {options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>
                        {option.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
