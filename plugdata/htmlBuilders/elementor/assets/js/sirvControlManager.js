/*jQuery( window ).on( 'elementor:init', function() {
    var ControlSirvView = elementor.modules.controls.BaseData.extend( {
        onReady: function() {
            var self = this,
                sirv_data = this.model.get( 'sirv_data' );

                console.log(sirv_data);
                var test = _.extend(sirv_data, {'key1': Math.random()});
                console.log(sirv_data);
                window.tstelementor = elementor;
                console.log(elementor);
                //this.model.set('sirv_data', sirv_data);
                this.saveValue();

        },

        saveValue: function() {
            this.setValue( this.sirv_data );
        },

        onBeforeDestroy: function() {
            this.saveValue();
            //this.ui.textarea.emojioneArea().destroy();
        }
    } );
    elementor.addControlView( 'sirvcontrol', ControlSirvView );
} );*/

jQuery(function($){
    window.updateElementorSirvControl = function(jsonStr, isOnLoadRender){
        let $showShContainer = $('.sirv-data-elementor');
        let $hiddenFieldEl = $('input[data-setting=sirv-data-string]');

        //console.log('jsonStr => ', jsonStr);

        let jStr = (jsonStr == '' && $hiddenFieldEl.val() !== '') ? $hiddenFieldEl.val() : jsonStr;

        //console.log('$hiddenFieldEl.val() =>', $hiddenFieldEl.val());

        //console.log('jStr => ', jStr);

        renderElementorControlShData($showShContainer, jStr);

        if(!isOnLoadRender) $hiddenFieldEl.val(jStr).trigger('input');
    }


    function renderElementorControlShData(selector, jsonStr){
        let elementorObj = (jsonStr !== '' && isJsonString(jsonStr)) ? JSON.parse(jsonStr) : null;
        let shortcode = isPlainObject(elementorObj) && isPlainObject(elementorObj.shortcode) ? elementorObj.shortcode : {};
        let fullImages = isPlainObject(elementorObj) && isPlainObject(elementorObj.images) ? elementorObj.images : {};
        let shortcodeId = toPositiveInt(shortcode.id);
        let renderTemplate = '';

        // the conditions below mirror SirvWidget::render(): preview exactly what the page will render
        if (shortcodeId){
            let id = shortcodeId;
            let templateStart = '<div class="sirv-sc-view data-id-'+ id +'" data-id="'+ id +'" data-shortcode="%5Bsirv-gallery%20id%3D'+ id +'%5D">' +
                                    '<div class="sirv-overlay" data-id="'+ id +'">' +
                                        '<span class="sirv-overlay-text">'+ overlayText(shortcode.type, shortcode.count, 'Gallery #' + id) +'</span>' +
                                        '<a href="#" title="Delete gallery" class="sirv-delete-sc-view sc-view-button sc-buttons-hide dashicons dashicons-no" data-id="'+ id +'" data-mce-href="#">Delete Gallery</a>' +
                                        '<a href="#" data-id="'+ id +'" title="Edit gallery" class="sirv-edit-sc-view sc-view-button sc-buttons-hide dashicons dashicons-admin-generic" data-mce-href="#">Edit Gallery</a>' +
                                        '<br data-mce-bogus="1">' +
                                    '</div>';

            renderTemplate = templateStart + renderThumbs(Array.isArray(shortcode.images) ? shortcode.images : []) + '</div>';
        }else if(isPlainObject(fullImages.full) && Array.isArray(fullImages.full.imagesData) && fullImages.full.imagesData.length > 0){
            let templateStart = '<div class="sirv-sc-view">' +
                                    '<div class="sirv-overlay">' +
                                        '<span class="sirv-overlay-text">'+ overlayText(fullImages.full.type, fullImages.full.count, fullImages.full.imagesData.length + ' images') +'</span>' +
                                        '<a href="#" title="Delete gallery" class="sirv-delete-sc-view sc-view-button sc-buttons-hide dashicons dashicons-no" data-mce-href="#">Delete Gallery</a>' +
                                        '<br>' +
                                    '</div>';

            renderTemplate = templateStart + renderThumbs(Array.isArray(fullImages.thumbs) ? fullImages.thumbs : []) + '</div>';
        }else{
            // empty or broken data: show the empty control so media can be chosen again
            $(selector).empty();
            return;
        }

        $(selector).empty();
        $(selector).append(renderTemplate);
        bindEventstoShControl();
    }


    // "type: count images" when both were saved, the fallback label for incomplete records
    function overlayText(type, count, fallback){
        let hasValue = function(value){ return (typeof value === 'string' && value !== '') || typeof value === 'number'; };

        return (hasValue(type) && hasValue(count)) ? escapeHtml(type) + ': ' + escapeHtml(count) + ' images' : escapeHtml(fallback);
    }


    function renderThumbs(thumbs){
        let templateImages = '';

        thumbs.forEach( function(imageSrc) {
            if(typeof imageSrc !== 'string' || imageSrc === '') return;

            imageSrc = escapeHtml(imageSrc);
            templateImages += '<img src="'+ imageSrc +'" alt="" data-mce-src="'+ imageSrc +'">';
        });

        return templateImages;
    }


    function bindEventstoShControl(){
        $('.sirv-delete-sc-view').on('click', deleteShortcode);
        $('.sirv-edit-sc-view').on('click', editShortcode);
    }


    function deleteShortcode(selector){
        $('input[data-setting=sirv-data-string]').val('').trigger('input');
        $('.sirv-data-elementor').empty();
    }


    function editShortcode(){
        // data-id was validated when the preview was built
        let id = toPositiveInt($(this).attr('data-id'));

        if(!id) return;

        window.isSirvElementor = true;

        renderSirvModalWindowWithParams(id, true, false, false, function(){
        });

    }


    function toPositiveInt(value){
        let num = (typeof value === 'string' && /^\d+$/.test(value)) ? Number(value) : value;

        return (typeof num === 'number' && Number.isInteger(num) && num > 0) ? num : 0;
    }


    // widget JSON is author-controlled: escape every value placed into the templates above
    function escapeHtml(value) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };

        return String(value).replace(/[&<>"']/g, function(m) { return map[m]; });
    }


    function isPlainObject(value) {
        return value !== null && typeof value === 'object' && !Array.isArray(value);
    }


    function isJsonString(str) {
        try {
            JSON.parse(str);
        } catch (e) {
            return false;
        }
        return true;
    }

    $(window).on('renderShPanel', function(){
        setTimeout(function(){updateElementorSirvControl('', true);}, 300);
    });


    $(document).ready(function(){
        $('body').on('click', '.sirv-elementor-add-media', function(event){
            window.isSirvElementor = true;
        });

    }); // dom ready end

}); //closure end
