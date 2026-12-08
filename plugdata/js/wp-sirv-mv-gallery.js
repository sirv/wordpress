//-------------------------gloval MV vars------------------------------
let captions = [];
// Mirrors the wp_kses allowlist that Sirv_Gallery_MV::getCaptions() applies on the server.
const SIRV_CAPTION_ALLOWED_TAGS = { EM: [], STRONG: [], B: [], I: [], BR: [], A: ['href', 'target', 'rel'] };
// Default wp_allowed_protocols(), which wp_kses() applies to captions on the server.
const SIRV_CAPTION_ALLOWED_PROTOCOLS = [
    'http:', 'https:', 'ftp:', 'ftps:', 'mailto:', 'news:', 'irc:', 'irc6:', 'ircs:', 'gopher:', 'nntp:', 'feed:',
    'telnet:', 'mms:', 'rtsp:', 'sms:', 'svn:', 'tel:', 'fax:', 'xmpp:', 'webcal:', 'urn:',
];
const SIRV_CAPTION_DROPPED_TAGS = ['script', 'style'];
//---------------------------------------------------------------------

// Sirv.on() reports every viewer on the page. Only the gallery shortcode prints captions as a JSON script,
// which post content filtered by kses cannot contain.
function sirvGetCaptionsData(id) {
    let data = document.getElementById(id + '-captions');

    return data && data.tagName === 'SCRIPT' && data.type === 'application/json' ? data.textContent : '';
}

// Copies only the allowed formatting from an inert parsed document, so a caption never runs markup.
function sirvCopyCaptionNodes(source, target) {
    source.childNodes.forEach(function (node) {
        if (node.nodeType === Node.TEXT_NODE) {
            target.appendChild(document.createTextNode(node.nodeValue));
            return;
        }
        if (node.nodeType !== Node.ELEMENT_NODE || SIRV_CAPTION_DROPPED_TAGS.indexOf(node.localName) !== -1) return;

        if (!Object.prototype.hasOwnProperty.call(SIRV_CAPTION_ALLOWED_TAGS, node.tagName)) {
            sirvCopyCaptionNodes(node, target);
            return;
        }

        let element = document.createElement(node.tagName);
        SIRV_CAPTION_ALLOWED_TAGS[node.tagName].forEach(function (name) {
            if (node.hasAttribute(name)) element.setAttribute(name, node.getAttribute(name));
        });
        if (element.hasAttribute('href') && SIRV_CAPTION_ALLOWED_PROTOCOLS.indexOf(element.protocol) === -1) {
            element.removeAttribute('href');
        }

        sirvCopyCaptionNodes(node, element);
        target.appendChild(element);
    });
}

function sirvSetCaption($caption, html) {
    let source = new DOMParser().parseFromString(typeof html === 'string' ? html : '', 'text/html').body;

    $caption.each(function () {
        let fragment = document.createDocumentFragment();
        sirvCopyCaptionNodes(source, fragment);
        jQuery(this).empty().append(fragment);
    });
}

function initializeCaption(id) {
    let capsData = sirvGetCaptionsData(id);

    if(!!capsData){
        let caps = JSON.parse(capsData);

        if(!!caps.length) {
            captions[id] = caps;

            if (!jQuery('.sirv-mv-caption.' + id).length) {
                jQuery('#' + id + ' .smv-slides-box').after(jQuery('<div>', { 'class': 'sirv-mv-caption ' + id }));
            }
            sirvSetCaption(jQuery('.sirv-mv-caption.' + id), captions[id][0]);
        }
    }
}

jQuery(document).ready(function () {
    //------------------------------------Media Viewer-------------------------------------//
    if(!!window.Sirv){
        Sirv.on('viewer:ready', function(viewer) {
            initializeCaption(viewer.id);
        });

        Sirv.on('viewer:beforeSlideIn', function(slide){
            let index = slide.index;
            let id = slide.parent().id;
            if (!!captions[id]){
                sirvSetCaption(jQuery('.sirv-mv-caption.' + id), captions[id][index]);
            }
        });
    }

});
