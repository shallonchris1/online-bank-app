(function() {
    async function rasterizeLogo(logo) {
        const response = await fetch(logo.src, {cache: 'force-cache'});
        if (!response.ok) {
            throw new Error('Could not load the bank logo for the receipt.');
        }

        const svgBlobUrl = URL.createObjectURL(await response.blob());
        try {
            const image = new Image();
            image.src = svgBlobUrl;
            if (typeof image.decode === 'function') {
                await image.decode();
            } else {
                await new Promise(function(resolve, reject) {
                    image.onload = resolve;
                    image.onerror = reject;
                });
            }

            const canvas = document.createElement('canvas');
            canvas.width = 256;
            canvas.height = 256;
            const context = canvas.getContext('2d');
            if (!context) {
                throw new Error('Could not prepare the bank logo for the receipt.');
            }
            context.drawImage(image, 0, 0, canvas.width, canvas.height);
            return canvas.toDataURL('image/png');
        } finally {
            URL.revokeObjectURL(svgBlobUrl);
        }
    }

    function getSafeReceiptReference(receipt) {
        const reference = receipt.querySelector('.receipt-reference strong')?.textContent.trim() || 'receipt';
        return reference.replace(/[^a-z0-9_-]+/gi, '-').replace(/^-|-$/g, '') || 'receipt';
    }

    function downloadReceiptImage(imageBlob, safeReference) {
        const downloadUrl = URL.createObjectURL(imageBlob);
        const downloadLink = document.createElement('a');
        downloadLink.href = downloadUrl;
        downloadLink.download = 'merchant-bank-receipt-' + safeReference + '.png';
        document.body.appendChild(downloadLink);
        downloadLink.click();
        downloadLink.remove();
        window.setTimeout(function() {
            URL.revokeObjectURL(downloadUrl);
        }, 30000);
    }

    window.createReceiptImageBlob = async function(receipt) {
        if (typeof window.html2canvas !== 'function') {
            throw new Error('Receipt image renderer is unavailable.');
        }

        const reference = receipt.querySelector('.receipt-reference strong')?.textContent.trim() || 'receipt';
        const safeReference = reference.replace(/[^a-z0-9_-]+/gi, '-').replace(/^-|-$/g, '') || 'receipt';
        const clone = receipt.cloneNode(true);
        clone.querySelector('.no-print')?.remove();
        clone.querySelector('#receiptActions')?.remove();
        clone.querySelector('#historyReceiptStatus')?.remove();
        clone.querySelector('#receiptShareStatus')?.remove();
        clone.style.width = '360px';
        clone.style.maxWidth = 'none';
        clone.style.margin = '0';
        clone.style.background = '#ffffff';
        clone.style.color = '#173b32';
        clone.style.height = 'auto';
        clone.style.minHeight = '0';
        clone.style.overflow = 'visible';

        const content = clone.querySelector('.receipt-content');
        if (content) {
            content.style.display = 'block';
            content.style.gridTemplateColumns = '1fr';
            content.style.height = 'auto';
            content.style.overflow = 'visible';
        }
        const summary = clone.querySelector('.receipt-summary');
        if (summary) {
            summary.style.minHeight = '230px';
        }
        const details = clone.querySelector('.receipt-details');
        if (details) {
            details.style.padding = '1.1rem';
        }
        clone.querySelectorAll('.transfer-receipt-row').forEach(function(row) {
            row.style.gap = '.65rem';
            const label = row.querySelector(':scope > :first-child');
            if (label) {
                label.style.flexBasis = '30%';
            }
        });

        const logo = clone.querySelector('.receipt-brandbar img');
        if (logo) {
            logo.style.width = '64px';
            logo.style.height = '64px';
            logo.style.flex = '0 0 64px';
            logo.style.objectFit = 'contain';
        }

        const captureHost = document.createElement('div');
        captureHost.id = 'receiptExportCaptureHost';
        captureHost.style.cssText = 'position:fixed;left:0;top:0;width:392px;padding:16px;background:#f4f6f4;z-index:2147483647;opacity:0;pointer-events:none;';
        captureHost.appendChild(clone);
        document.body.appendChild(captureHost);

        try {
            if (logo) {
                logo.src = await rasterizeLogo(receipt.querySelector('.receipt-brandbar img'));
                if (typeof logo.decode === 'function') {
                    await logo.decode();
                }
            }
            if (document.fonts?.ready) {
                await document.fonts.ready;
            }
            await new Promise(function(resolve) {
                requestAnimationFrame(function() {
                    requestAnimationFrame(resolve);
                });
            });
            const captureHeight = Math.ceil(clone.getBoundingClientRect().height);
            const canvas = await window.html2canvas(clone, {
                backgroundColor: '#f4f6f4',
                scale: 2,
                useCORS: true,
                logging: false,
                width: 360,
                height: captureHeight,
                windowWidth: 390,
                windowHeight: Math.max(window.innerHeight, captureHeight + 32),
                scrollX: 0,
                scrollY: 0,
                onclone: function(clonedDocument) {
                    const clonedHost = clonedDocument.getElementById('receiptExportCaptureHost');
                    if (clonedHost) {
                        clonedHost.style.opacity = '1';
                    }
                },
                imageTimeout: 15000
            });
            return await new Promise(function(resolve, reject) {
                canvas.toBlob(function(blob) {
                    if (blob) {
                        resolve(blob);
                    } else {
                        reject(new Error('Could not encode the receipt image.'));
                    }
                }, 'image/png');
            });
        } finally {
            captureHost.remove();
        }
    };

    window.saveReceiptAsImage = async function(receipt, statusElement, button) {
        if (button) {
            button.disabled = true;
        }

        try {
            const imageBlob = await window.createReceiptImageBlob(receipt);
            downloadReceiptImage(imageBlob, getSafeReceiptReference(receipt));
            if (statusElement) {
                statusElement.textContent = receipt.dataset.saveSuccess || 'Receipt image downloaded.';
            }
        } catch (error) {
            if (statusElement) {
                statusElement.textContent = receipt.dataset.saveFailed || 'The receipt image could not be saved. Please try again.';
            }
            throw error;
        } finally {
            if (button) {
                button.disabled = false;
            }
        }
    };

    window.shareReceiptAsImage = async function(receipt, statusElement, button) {
        if (button) {
            button.disabled = true;
        }

        try {
            const imageBlob = await window.createReceiptImageBlob(receipt);
            const safeReference = getSafeReceiptReference(receipt);
            let fileCanBeShared = false;
            let file = null;

            if (typeof File === 'function' &&
                typeof navigator.share === 'function' &&
                typeof navigator.canShare === 'function') {
                file = new File([imageBlob], 'merchant-bank-receipt-' + safeReference + '.png', {type: 'image/png'});
                try {
                    fileCanBeShared = navigator.canShare({files: [file]});
                } catch (error) {
                    fileCanBeShared = false;
                }
            }

            if (fileCanBeShared && file) {
                await navigator.share({
                    title: receipt.dataset.shareTitle || 'Transfer receipt',
                    files: [file]
                });
                if (statusElement) {
                    statusElement.textContent = '';
                }
                return;
            }

            downloadReceiptImage(imageBlob, safeReference);
            if (statusElement) {
                statusElement.textContent = [
                    receipt.dataset.shareUnavailable || 'Sharing images is not available in this browser.',
                    receipt.dataset.saveSuccess || 'Receipt image downloaded.'
                ].join(' ');
            }
        } catch (error) {
            if (error.name !== 'AbortError' && statusElement) {
                statusElement.textContent = receipt.dataset.shareFailed || 'Could not share the receipt. Please try again.';
            }
            throw error;
        } finally {
            if (button) {
                button.disabled = false;
            }
        }
    };
})();
