
declare function route(name: string, params?: any): string
import { Head } from "@inertiajs/react";

import ProfileDetailsForm from '@/components/Users/ProfileDetailsForm';
import AppLayout from "@/layouts/app-layout";

interface Props {
    user: any;
}

export default function EditUserProfile({
    user,
}: Props) {

    return (

        <AppLayout>

            <Head title="Edit User Profile" />

            <div className="max-w-3xl p-6">

                <ProfileDetailsForm
                    user={user}
                    updateRoute={route(
                        "admin.users.profile.update",
                        user.id
                    )}
                />

            </div>

        </AppLayout>

    );
}