import { confirmAction } from '@/lib/sweetAlert';

export function submitAlumniTransfer(submit) {
    submit(false, async (errors) => {
        if (!errors.confirm_outstanding) {
            return;
        }

        const confirmed = await confirmAction({
            title: 'Siswa masih memiliki tanggungan',
            text: errors.confirm_outstanding,
            confirmButtonText: 'Tetap pindahkan ke alumni',
            danger: true,
        });

        if (confirmed) {
            submit(true, () => {});
        }
    });
}
