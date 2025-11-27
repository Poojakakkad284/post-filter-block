(function (wp) {
	const { registerBlockType } = wp.blocks;
	const { createElement, useState, useEffect } = wp.element;
	const { InspectorControls } = wp.blockEditor || wp.editor;
	const { PanelBody, SelectControl, RangeControl } = wp.components;
	const apiFetch = wp.apiFetch;

	registerBlockType('pfb/post-list', {
		title: 'Post List (filter)',
		icon: 'list-view',
		category: 'widgets',
		attributes: {
			difficulty: { type: 'string', default: '' },
			postsToShow: { type: 'number', default: 5 },
			columns: { type: 'number', default: 3 },
		},
		edit: function (props) {
			const { attributes, setAttributes, className } = props;
			const { difficulty, postsToShow, columns } = attributes;

			const [options, setOptions] = useState([{ label: 'All', value: '' }]);
			const [previewPosts, setPreviewPosts] = useState([]);
			const [loadingDiff, setLoadingDiff] = useState(true);
			const [loadingPosts, setLoadingPosts] = useState(true);

			// Fetch possible difficulty values
			useEffect(function () {
				let cancelled = false;
				setLoadingDiff(true);
				apiFetch({ path: '/post-filter-block/v1/difficulties' })
					.then(function (data) {
						if (cancelled) return;
						const opts = [{ label: 'All', value: '' }].concat(
							data.map(function (v) {
								return { label: v, value: v };
							})
						);
						setOptions(opts);
					})
					.catch(function () {
						setOptions([{ label: 'All', value: '' }]);
					})
					.finally(function () {
						if (!cancelled) setLoadingDiff(false);
					});
				return function () { cancelled = true; };
			}, []);

			// Fetch preview posts for the selected difficulty
			useEffect(function () {
				let cancelled = false;
				setLoadingPosts(true);
				const path = '/post-filter-block/v1/posts?per_page=' + postsToShow + (difficulty ? '&difficulty=' + encodeURIComponent(difficulty) : '');
				apiFetch({ path: path })
					.then(function (data) {
						if (cancelled) return;
						setPreviewPosts(data);
					})
					.catch(function () {
						setPreviewPosts([]);
					})
					.finally(function () {
						if (!cancelled) setLoadingPosts(false);
					});
				return function () { cancelled = true; };
			}, [difficulty, postsToShow]);

			return createElement(
				'div',
				{ className: className + ' pfb-block-editor' },
				createElement(
					InspectorControls,
					null,
					createElement(
						PanelBody,
						{ title: 'Filter Settings', initialOpen: true },
						createElement(SelectControl, {
							label: 'Difficulty',
							value: difficulty,
							options: options,
							onChange: function (val) {
								setAttributes({ difficulty: val });
							},
							disabled: loadingDiff,
						}),
						createElement(RangeControl, {
							label: 'Number of posts to show',
							value: postsToShow,
							onChange: function (val) {
								setAttributes({ postsToShow: val });
							},
							min: 1,
							max: 20,
						}),
						createElement(RangeControl, {
							label: 'Columns (grid)',
							value: columns,
							onChange: function (val) {
								setAttributes({ columns: val });
							},
							min: 1,
							max: 4,
						})
					)
				),
				createElement(
					'div',
					{ className: 'pfb-editor-preview' },
					createElement('h4', null, 'Post list preview'),
					loadingPosts ? createElement('p', null, 'Loading posts…') : null,
					!loadingPosts && previewPosts.length === 0 ? createElement('p', null, 'No posts found for the selected filter.') : null,
					!loadingPosts && previewPosts.length > 0 ? createElement(
						'ul',
						{ className: 'pfb-preview-list pfb-columns-' + columns },
						previewPosts.map(function (post) {
							return createElement(
								'li',
								{ key: post.id, className: 'pfb-preview-item' },
								post.featured_image ? createElement('div', { className: 'pfb-preview-thumb' }, createElement('img', { src: post.featured_image, alt: post.title })) : null,
								createElement('h5', null, post.title),
								createElement('div', { className: 'pfb-preview-excerpt' }, post.excerpt),
								post.difficulty ? createElement('div', { className: 'pfb-preview-meta' }, 'Difficulty: ' + post.difficulty) : null
							);
						})
					) : null
				)
			);
		},
		save: function () {
			// Server-side rendered block
			return null;
		},
	});
})(window.wp);