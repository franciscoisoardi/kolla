$(document).ready(function() {
    $("span.select2-container").addClass('form-control');
    
    $("#colapsador").on('click',function() {
        if($(this).hasClass('collapsed')){
            $(this).children('i').removeClass('bi-arrows-collapse');
            $(this).children('i').addClass('bi-arrows-expand');
        } else {
            $(this).children('i').removeClass('bi-arrows-expand');
            $(this).children('i').addClass('bi-arrows-collapse');
        }
        
    }); 
	
	$(".val_telefono").inputmask("+9{2,4} (9{2,5}) 9{4}[-]9{0,6}");
    
});