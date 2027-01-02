import { useState } from 'react';
import { MediaLibrary } from '@/components/media-library';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogClose,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import type { Car } from '@/types';

type CarDialogProps = {
    car?: Car;
    pending: boolean;
    error?: string;
    onClose: () => void;
    onSave: (changes: object) => Promise<boolean>;
};

export function CarDialog({ car, pending, error, onClose, onSave }: CarDialogProps) {
    const [image, setImage] = useState(car?.car_image ?? '');
    const [choosing, setChoosing] = useState(false);
    const [active, setActive] = useState(car?.status ?? true);
    const [featured, setFeatured] = useState(car?.is_featured ?? true);
    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open && !pending) onClose();
            }}
        >
            <DialogContent showCloseButton={!pending} className="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{car ? 'Edit car' : 'Add car'}</DialogTitle>
                    <DialogDescription>Set vehicle details, availability and fares in rupees.</DialogDescription>
                </DialogHeader>
                <form
                    onSubmit={async (event) => {
                        event.preventDefault();
                        const details = Object.fromEntries(new FormData(event.currentTarget));
                        if (
                            await onSave({
                                ...details,
                                car_image: image || null,
                                status: active,
                                is_featured: featured,
                            })
                        )
                            onClose();
                    }}
                >
                    <fieldset disabled={pending} className="grid grid-cols-2 gap-4">
                        <label className="col-span-2 sm:col-span-1">
                            Car name
                            <Input required name="car_name" maxLength={120} defaultValue={car?.car_name} />
                        </label>
                        <label className="col-span-2 sm:col-span-1">
                            Model
                            <Input name="car_model" maxLength={60} defaultValue={car?.car_model ?? ''} />
                        </label>
                        <label>
                            Passengers
                            <Input
                                required
                                type="number"
                                min="1"
                                max="50"
                                name="passengers"
                                defaultValue={car?.passengers ?? 4}
                            />
                        </label>
                        <label>
                            Bags
                            <Input required type="number" min="0" max="50" name="bags" defaultValue={car?.bags ?? 2} />
                        </label>
                        <label>
                            Fuel
                            <Input name="fuel_type" maxLength={60} defaultValue={car?.fuel_type ?? ''} />
                        </label>
                        <label>
                            AC
                            <Input name="ac_type" maxLength={60} defaultValue={car?.ac_type ?? ''} />
                        </label>
                        <label>
                            Transmission
                            <Input
                                name="transmission_type"
                                maxLength={60}
                                defaultValue={car?.transmission_type ?? ''}
                            />
                        </label>
                        <label>
                            Sort order
                            <Input
                                required
                                type="number"
                                min="0"
                                name="sort_order"
                                defaultValue={car?.sort_order ?? 0}
                            />
                        </label>
                        <label>
                            Round trip (₹/km)
                            <Input
                                type="number"
                                name="price_per_km"
                                min="0"
                                step=".01"
                                defaultValue={car?.price_per_km ?? ''}
                                placeholder="Default 10"
                            />
                        </label>
                        <label>
                            One-way (₹/km)
                            <Input
                                type="number"
                                name="price_per_km_one_way"
                                min="0"
                                step=".01"
                                defaultValue={car?.price_per_km_one_way ?? ''}
                                placeholder="Round trip + 6"
                            />
                        </label>
                        <label>
                            Local (₹/hour)
                            <Input
                                type="number"
                                name="price_per_hour"
                                min="0"
                                step=".01"
                                defaultValue={car?.price_per_hour ?? ''}
                                placeholder="Default 250"
                            />
                        </label>
                        <label>
                            Minimum fare (₹)
                            <Input
                                type="number"
                                name="base_fare"
                                min="0"
                                step=".01"
                                defaultValue={car?.base_fare ?? ''}
                                placeholder="Default 300"
                            />
                        </label>
                        <label className="col-span-2">
                            Description
                            <Textarea name="description" maxLength={1000} defaultValue={car?.description ?? ''} />
                        </label>
                        <div className="col-span-2 flex flex-wrap items-center gap-2">
                            {image && (
                                <img className="h-12 w-20 rounded object-contain" src={image} alt="Selected car" />
                            )}
                            <Button type="button" variant="outline" onClick={() => setChoosing(true)}>
                                {image ? 'Change image' : 'Choose image'}
                            </Button>
                            {image && (
                                <Button type="button" variant="ghost" onClick={() => setImage('')}>
                                    Remove image
                                </Button>
                            )}
                        </div>
                        <label className="flex items-center gap-2">
                            <Switch checked={active} onCheckedChange={setActive} />
                            Active
                        </label>
                        <label className="flex items-center gap-2">
                            <Switch checked={featured} onCheckedChange={setFeatured} />
                            Featured
                        </label>
                        {error && (
                            <p role="alert" className="col-span-2 text-destructive">
                                {error}
                            </p>
                        )}
                        <DialogFooter className="col-span-2">
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button>{pending ? 'Saving…' : car ? 'Save changes' : 'Add car'}</Button>
                        </DialogFooter>
                    </fieldset>
                </form>
                <Dialog open={choosing} onOpenChange={setChoosing}>
                    <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-5xl">
                        <DialogHeader>
                            <DialogTitle>Choose a car image</DialogTitle>
                            <DialogDescription>Upload an image or select one from the media library.</DialogDescription>
                        </DialogHeader>
                        <MediaLibrary
                            onSelect={(url) => {
                                setImage(url);
                                setChoosing(false);
                            }}
                        />
                    </DialogContent>
                </Dialog>
            </DialogContent>
        </Dialog>
    );
}
