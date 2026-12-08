{{-- 
    PROMOTION FORM PARTIAL
    Structurally NOT a marks grid — it's a promotion action button with confirmation dialog.
    The ds-grid-marks pattern does not apply to this view.
    Included by combined-sheet.blade.php on the last term's sheet, once the sitting is released.
--}}
<form
    id="promotionForm"
    method="POST"
    action="{{ route('admin.students.promote') }}"
    class="flex items-end justify-end gap-2"
>
    @csrf
    <input type="hidden" name="sectionId" value="{{ $class->id }}">
    <input type="hidden" name="termId" value="{{ request('term') }}">
    <input type="hidden" name="examTypeId" value="{{ request('examType') }}">

    <button
        type="button"
        id="promoteBtn"
        class="ds-btn ds-btn-primary"
    >
        Finalize Promotion
    </button>
</form>

@push('scripts')
<script>
$(document).ready(function () {

    $('#promoteBtn').on('click', function () {

        swal({
            title: "Finalize Student Promotion?",
            text: "Learners who meet the promotion rule move to the next class for next year; the rest repeat this class. You will see how many moved.",
            icon: "warning",
            buttons: {
                cancel: {
                    text: "Cancel",
                    value: false,
                    visible: true
                },
                confirm: {
                    text: "Yes, Finalize",
                    value: true
                }
            },
            dangerMode: true,
        })
        .then((confirmed) => {

            if (confirmed) {

                swal({
                    title: "Processing...",
                    text: "Promoting learners. Please wait.",
                    icon: "info",
                    buttons: false,
                    closeOnClickOutside: false,
                    closeOnEsc: false
                });

                $('#promotionForm').submit();
            }
        });
    });

});
</script>
@endpush