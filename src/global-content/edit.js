import { __ } from '@wordpress/i18n';
import { decodeEntities } from '@wordpress/html-entities';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, ComboboxControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useEffect } from '@wordpress/element';
import ServerSideRender from '@wordpress/server-side-render';
import './editor.scss';

/**
 * The edit function describes the structure of your block in the context of the
 * editor. This represents what the editor will render when the block is used.
 *
 * @param {Object}   props               Block props.
 * @param {Object}   props.attributes    The block attributes.
 * @param {Function} props.setAttributes Updates the block attributes.
 * @return {Element} Element to render.
 */
export default function Edit( { attributes, setAttributes } ) {
	const { selectedPostId, selectedSlug } = attributes;

	// Fetch posts of type 'jcore-global-content'
	const posts = useSelect(
		( select ) =>
			select( 'core' ).getEntityRecords(
				'postType',
				'jcore-global-content',
				{
					per_page: -1,
				}
			),
		[]
	);

	// Blocks saved before the slug was stored get it filled in when opened.
	useEffect( () => {
		if ( ! selectedPostId || selectedSlug || ! posts ) {
			return;
		}
		const post = posts.find( ( item ) => item.id === selectedPostId );
		if ( post?.slug ) {
			setAttributes( { selectedSlug: post.slug } );
		}
	}, [ selectedPostId, selectedSlug, posts, setAttributes ] );

	const postOptions = posts
		? posts.map( ( post ) => ( {
				label: decodeEntities( post.title.rendered ) || `#${ post.id }`,
				value: post.id,
		  } ) )
		: [ { label: __( 'Loading…', 'jcore-maailma' ), value: 0 } ];

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'jcore-maailma' ) }>
					<ComboboxControl
						label={ __( 'Select Global Content', 'jcore-maailma' ) }
						value={ selectedPostId || 0 }
						options={ [
							{
								label: __( 'Select a post', 'jcore-maailma' ),
								value: 0,
							},
							...postOptions,
						] }
						onChange={ ( value ) => {
							const id = parseInt( value, 10 ) || 0;
							const post = posts?.find(
								( item ) => item.id === id
							);
							setAttributes( {
								selectedPostId: id,
								selectedSlug: post?.slug ?? '',
							} );
						} }
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...useBlockProps() }>
				<ServerSideRender
					block="jco/global-content"
					attributes={ attributes }
				/>
			</div>
		</>
	);
}
