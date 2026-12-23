$(document).on('toggleSection', '.service', function () {
    if (this.open) {
        $('.service').not(this).prop('open', false);
        $(this).find('.description').stop(true,true).hide().fadeIn(
            matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 180
        );
    }
});
$('.service').each(function () {
    this.addEventListener('toggle', () => $(this).trigger('toggleSection'));
});
$('#request').on('input', 'textarea, input[name=name]', function () {
    this.setCustomValidity(this.value.trim() ? '' : 'Введите текст.');
});
