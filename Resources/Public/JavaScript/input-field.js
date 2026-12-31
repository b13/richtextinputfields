import { Plugin } from '@ckeditor/ckeditor5-core';
import { plainTextToHtml } from '@ckeditor/ckeditor5-clipboard';

/**
 * Brings two options of the "minimal-input-field" preset to CKEditor 5:
 *
 * - forcePasteAsPlainText: pasted or dropped content is inserted as plain text
 * - wordcount.maxCharCount: the number of characters is limited (set from TCA "max")
 */
export class InputField extends Plugin {
  static get pluginName() {
    return 'RichtextInputFieldsInputField';
  }

  init() {
    const editor = this.editor;
    if (editor.config.get('forcePasteAsPlainText')) {
      this.forcePasteAsPlainText();
    }
    const maxCharCount = parseInt(editor.config.get('wordcount.maxCharCount') || 0, 10);
    if (maxCharCount > 0) {
      this.limitCharacters(maxCharCount);
      this.showLimit(maxCharCount);
    }
  }

  forcePasteAsPlainText() {
    const editor = this.editor;
    // Runs after PasteFromOffice (priority "high"), which restores the HTML
    // of content from Word or Google Docs in older CKEditor 5 versions.
    this.listenTo(editor.plugins.get('ClipboardPipeline'), 'inputTransformation', (event, data) => {
      const text = data.dataTransfer.getData('text/plain') || this.getPlainText(data.content);
      data.content = editor.data.htmlProcessor.toView(plainTextToHtml(text));
    });
  }

  getPlainText(viewNode) {
    if (viewNode.is('$text')) {
      return viewNode.data;
    }
    if (viewNode.is('element', 'br')) {
      return '\n';
    }
    // The clipboard content is not mapped to the model yet, so its elements are
    // told apart by name.
    const isBlock = (node) => node.is('element') && /^(p|div|h[1-6]|li|ul|ol|tr|table|blockquote|pre)$/.test(node.name);
    let text = '';
    let previous = null;
    for (const child of viewNode.getChildren ? viewNode.getChildren() : []) {
      const childText = this.getPlainText(child);
      if (previous && (isBlock(previous) || isBlock(child)) && text && childText) {
        text += '\n';
      }
      text += childText;
      previous = child;
    }
    return text;
  }

  /**
   * Counts Unicode characters, so an emoji like 😀 is one character and is never cut in half.
   */
  countCharacters() {
    const model = this.editor.model;
    let count = 0;
    for (const item of model.createRangeIn(model.document.getRoot()).getItems()) {
      if (item.is('$textProxy')) {
        count += Array.from(item.data).length;
      }
    }
    return count;
  }

  limitCharacters(maxCharCount) {
    const model = this.editor.model;
    // Content that was already too long when it was loaded is left as it is, it just cannot grow.
    let allowed = maxCharCount;
    model.document.on('change:data', () => {
      allowed = Math.max(maxCharCount, this.countCharacters());
    });

    // Remove characters over the limit from the end of what was just inserted.
    model.document.registerPostFixer((writer) => {
      // Loading content is not undoable, undo and redo only restore a former state.
      if (!writer.batch.isUndoable || writer.batch.isUndo) {
        return false;
      }
      let excess = this.countCharacters() - allowed;
      if (excess <= 0) {
        return false;
      }
      let changed = false;
      const inserts = model.document.differ.getChanges().filter((change) => change.type === 'insert');
      for (let i = inserts.length - 1; i >= 0 && excess > 0; i--) {
        const range = writer.createRange(inserts[i].position, inserts[i].position.getShiftedBy(inserts[i].length));
        const textProxies = Array.from(range.getItems()).filter((item) => item.is('$textProxy'));
        for (let j = textProxies.length - 1; j >= 0 && excess > 0; j--) {
          const textProxy = textProxies[j];
          const removed = Array.from(textProxy.data).slice(-excess);
          writer.remove(writer.createRange(
            writer.createPositionAt(textProxy.parent, textProxy.endOffset - removed.join('').length),
            writer.createPositionAt(textProxy.parent, textProxy.endOffset)
          ));
          excess -= removed.length;
          changed = true;
        }
      }
      return changed;
    });
  }

  showLimit(maxCharCount) {
    const editor = this.editor;
    if (!editor.plugins.has('WordCount')) {
      return;
    }
    const wordCount = editor.plugins.get('WordCount');
    const render = () => {
      const element = wordCount.wordCountContainer.querySelector('.ck-word-count__characters');
      if (element) {
        element.textContent = element.textContent.replace(/\d+(\s*\/\s*\d+)?\s*$/, this.countCharacters() + ' / ' + maxCharCount);
      }
    };
    wordCount.on('update', () => setTimeout(render, 0));
    editor.on('ready', render);
  }
}
