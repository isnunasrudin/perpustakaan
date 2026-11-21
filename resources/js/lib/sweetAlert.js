import Swal from 'sweetalert2';

export { Swal };

const base = {
    reverseButtons: true,
    buttonsStyling: true,
    confirmButtonColor: '#223f37',
    cancelButtonColor: '#7b7262',
    customClass: {
        popup: 'swal-app-popup',
        title: 'swal-app-title',
        confirmButton: 'swal-app-confirm',
        cancelButton: 'swal-app-cancel',
    },
};

export function confirmAction({
    title,
    text = null,
    html = null,
    confirmButtonText = 'Ya, lanjutkan',
    cancelButtonText = 'Batal',
    icon = 'warning',
    danger = false,
}) {
    return Swal.fire({
        ...base,
        title,
        ...(text ? { text } : {}),
        ...(html ? { html } : {}),
        icon,
        showCancelButton: true,
        confirmButtonText,
        cancelButtonText,
        focusCancel: true,
        confirmButtonColor: danger ? '#e11d48' : base.confirmButtonColor,
    }).then((result) => result.isConfirmed);
}
