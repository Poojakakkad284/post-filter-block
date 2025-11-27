/**
 * Block: post-list-block
 * build/index.js (or src/index.js to be compiled)
 */

import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import {
    PanelBody,
    TextControl,
    SelectControl,
    RangeControl,
    Button,
    Spinner,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import apiFetch from '@wordpress/api-fetch';
import { useState } from '@wordpress/element';

registerBlockType('post-list-block/post-list', {
    title: __('Post List (Filter)', 'post-list-block'),
    category: 'widgets',
    icon: 'list-view',
    attributes: {
        metaKey: {
            type: 'string',
            default: '',
        },
        metaValue: {
            type: 'string',
            default: '',
        },
        postsPerPage: {
            type: 'number',
            default: 5,
        },
    },
    edit: (props) => {
        const { attributes, setAttributes, className } = props;
        const { metaKey, metaValue, postsPerPage } = attributes;

        const [loadingValues, setLoadingValues] = useState(false);
        const [valuesOptions, setValuesOptions] = useState([]);
        const [error, setError] = useState('');

        const fetchMetaValues = (key) => {
            if (!key) {
                setValuesOptions([]);
                setAttributes({ metaValue: '' });
                return;
            }

            setLoadingValues(true);
            setError('');

            // Construct REST URL from localized settings if available
            const restBase = window.postListBlockSettings ? window.postListBlockSettings.restBase : '/wp-json/post-list-block/v1';
            apiFetch({ path: `${restBase}/meta-values?meta_key=${encodeURIComponent(key)}` })
                .then((res) => {
                    if (res && res.values) {
                        const opts = res.values.map((v) => ({ label: v, value: v }));
                        setValuesOptions(opts);
                        // If current metaValue not in opts, clear it
                        if (!opts.find((o) => o.value === metaValue)) {
                            setAttributes({ metaValue: '' });
                        }
                    } else {
                        setValuesOptions([]);
                        setAttributes({ metaValue: '' });
                    }
                })
                .catch((err) => {
                    setError(__('Failed to load values', 'post-list-block'));
                    setValuesOptions([]);
                })
                .finally(() => setLoadingValues(false));
        };

        return (
            <div className={className}>
                <InspectorControls>
                    <PanelBody title={__('Filter settings', 'post-list-block')} initialOpen={true}>
                        <TextControl
                            label={__('Custom field (meta key)', 'post-list-block')}
                            value={metaKey}
                            onChange={(val) => {
                                setAttributes({ metaKey: val });
                            }}
                            help={__('Enter the meta key (example: event_date, difficulty_level).', 'post-list-block')}
                        />
                        <div style={{ marginTop: 8 }}>
                            <Button
                                isSecondary
                                onClick={() => fetchMetaValues(metaKey)}
                                disabled={!metaKey || loadingValues}
                            >
                                {loadingValues ? <Spinner /> : __('Load values for meta key', 'post-list-block')}
                            </Button>
                        </div>

                        {error && <div style={{ color: 'red', marginTop: 8 }}>{error}</div>}

                        {valuesOptions && valuesOptions.length > 0 ? (
                            <SelectControl
                                label={__('Filter by value', 'post-list-block')}
                                value={metaValue}
                                options={[{ label: __('— Any —', 'post-list-block'), value: '' }, ...valuesOptions]}
                                onChange={(val) => setAttributes({ metaValue: val })}
                            />
                        ) : (
                            <p style={{ marginTop: 8 }}>{__('No values loaded. Click "Load values for meta key".', 'post-list-block')}</p>
                        )}

                        <RangeControl
                            label={__('Posts to show', 'post-list-block')}
                            value={postsPerPage}
                            onChange={(val) => setAttributes({ postsPerPage: val })}
                            min={1}
                            max={20}
                        />
                    </PanelBody>
                </InspectorControls>

                <div className="post-list-block-editor-preview">
                    { /* Server-side render will call the PHP render callback and show accurate preview */}
                    <ServerSideRender
                        block="post-list-block/post-list"
                        attributes={attributes}
                    />
                </div>
            </div>
        );
    },

    save: () => {
        // Server-side rendered; return null
        return null;
    },
});
