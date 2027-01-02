import { AdminPage } from '@/components/admin-page';
import { MediaLibrary } from '@/components/media-library';

export default function MediaPage() {
    return (
        <AdminPage title="Media library">
            <MediaLibrary />
        </AdminPage>
    );
}
