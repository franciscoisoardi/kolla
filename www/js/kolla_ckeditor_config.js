CKEDITOR.editorConfig = function( config ) {
    config.toolbar_Toba = [
        {
            name: 'basicstyles',
            items : ['Bold','Italic','Underline','-']
        },
        {
            name: 'paragraph',
            items: ['Outdent','Indent','-','NumberedList','BulletedList']
        },
        {
            name: 'styles',
            items : ['Font','FontSize']
        },
        {
            name: 'justify',
            items: ['JustifyLeft','JustifyCenter','JustifyRight','JustifyBlock']
        },
        {
            name: 'colors',
            items : ['TextColor', 'BGColor']
        },
        {
            name: 'links',
            items : ['Image','Table','Link']
        },
        {
            name: 'tools',
            items : ['Maximize']
        }
    ];

    config.removeButtons = 'Subscript,Superscript,PasteText,PasteFromWord,Redo,Scayt,Unlink,Source,Strike,About';

    // Simplify the dialog windows.
    config.removeDialogTabs  = 'image:advanced;link:advanced';
    config.defaultLanguage   = 'es';
    config.language          = 'es';
    config.removePlugins     = 'elementspath';
    config.scayt_autoStartup = false;
    config.scayt_sLang       = 'es_ES';
    config.extraPlugins      = 'font,justify,colorbutton';
    config.allowedContent    = true;
    config.skin              = 'moono-lisa';

    config.sharedSpaces =
    {
        top : 'toolbar_Toba'
    };
};