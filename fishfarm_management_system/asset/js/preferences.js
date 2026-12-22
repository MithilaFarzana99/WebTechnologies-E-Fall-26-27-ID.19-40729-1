// Display preferences: changes the currency label and the weight label in the page text.
// DISPLAY_PREFS is written by the shared header, for example {currency: "BDT", weight: "kilo"}.
// Only the labels change, no number is converted.
let defaultCurrencyLabel = "Tk";
let defaultWeightLabel = "kg";

// Returns the text with the chosen labels
function changeLabels(text){
    let result = text;

    if(DISPLAY_PREFS.currency != defaultCurrencyLabel){
        result = result.split("Tk ").join(DISPLAY_PREFS.currency + " ");
        result = result.split("(Tk)").join("(" + DISPLAY_PREFS.currency + ")");
    }

    if(DISPLAY_PREFS.weight != defaultWeightLabel){
        result = result.split("(kg)").join("(" + DISPLAY_PREFS.weight + ")");
        result = result.split(" kg").join(" " + DISPLAY_PREFS.weight);
        result = result.split("/kg").join("/" + DISPLAY_PREFS.weight);
    }

    return result;
}

// Change one text node (scripts, styles, text areas and parts marked data-no-rewrite are left alone)
function changeTextNode(textNode){
    let parent = textNode.parentNode;

    if(parent == null){
        return;
    }

    if(parent.nodeName == 'SCRIPT' || parent.nodeName == 'STYLE' || parent.nodeName == 'TEXTAREA'){
        return;
    }

    if(parent.closest && parent.closest('[data-no-rewrite]')){
        return;
    }

    let newText = changeLabels(textNode.nodeValue);

    if(newText != textNode.nodeValue){
        textNode.nodeValue = newText;
    }
}

// Change every text node inside a node (or the node itself when it is a text node)
function changeLabelsInNode(node){
    if(node.nodeType == 3){
        changeTextNode(node);
        return;
    }

    if(node.nodeType != 1){
        return;
    }

    let walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT);
    let current = walker.nextNode();

    while(current){
        changeTextNode(current);
        current = walker.nextNode();
    }
}

function startDisplayPreferences(){
    if(typeof DISPLAY_PREFS == 'undefined'){
        return;
    }

    // Default labels: nothing to change
    if(DISPLAY_PREFS.currency == defaultCurrencyLabel && DISPLAY_PREFS.weight == defaultWeightLabel){
        return;
    }

    let content = document.querySelector('.content');

    if(content == null){
        return;
    }

    // The text that is already on the page
    changeLabelsInNode(content);

    // The text that Ajax adds later (tables, cards, messages)
    let observer = new MutationObserver(function(mutations){
        for(let i = 0; i < mutations.length; i++){
            let added = mutations[i].addedNodes;

            for(let j = 0; j < added.length; j++){
                changeLabelsInNode(added[j]);
            }
        }
    });

    observer.observe(content, {childList: true, subtree: true});
}

document.addEventListener('DOMContentLoaded', startDisplayPreferences);