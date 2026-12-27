<?php
/**
 * Enhanced Selection extension
 * Copyright (C) 2003-2008  SCK-CEN (Belgian Nuclear Research Centre)
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * See the COPYRIGHT file of this extension.
 */

/**
 * Reads the identifiers an Enhanced Selection attribute holds from the forms
 * they arrive in: the simplified string format of fromString()/toString(),
 * the serialized data_text of the old storage, and posted form values.
 *
 * The result is always a list of identifier strings. A value that is not a
 * scalar identifier or a list of them reads as an empty selection.
 *
 * Needs nothing from the kernel, so it can be tested on its own.
 */
class SckEnhancedSelectionIdentifiers
{
    /**
     * Reads the string format: one identifier as it is, or several as a PHP
     * serialized list of strings.
     *
     * Serialized values are read with allowed_classes => false, and only a
     * list of scalars or a single scalar is accepted.
     *
     * @param mixed $string
     *
     * @return string[]
     */
    public static function fromString( $string )
    {
        if ( !is_string( $string ) )
        {
            return self::normalize( $string );
        }

        if ( $string === '' )
        {
            return array();
        }

        if ( !self::looksSerialized( $string ) )
        {
            return array( $string );
        }

        $value = self::safeUnserialize( $string, $ok );
        if ( !$ok )
        {
            // Not valid serialized data after all: a plain identifier
            return array( $string );
        }

        if ( is_array( $value ) || is_string( $value ) || is_int( $value ) || is_float( $value ) )
        {
            return self::normalize( $value );
        }

        // Objects, booleans, null: not identifiers
        return array();
    }

    /**
     * Turns a value into a list of identifier strings.
     *
     * A scalar becomes a list of one; a list keeps its scalar entries cast to
     * strings. A list holding anything but scalars (an object, a nested
     * array) is refused whole and reads as an empty selection.
     *
     * @param mixed $value
     *
     * @return string[]
     */
    public static function normalize( $value )
    {
        if ( is_string( $value ) || is_int( $value ) || is_float( $value ) )
        {
            $value = (string)$value;
            return $value === '' ? array() : array( $value );
        }

        if ( !is_array( $value ) )
        {
            return array();
        }

        $identifiers = array();
        foreach ( $value as $item )
        {
            if ( !( is_string( $item ) || is_int( $item ) || is_float( $item ) ) )
            {
                return array();
            }

            $item = (string)$item;
            if ( $item !== '' )
            {
                $identifiers[] = $item;
            }
        }

        return $identifiers;
    }

    /**
     * Writes the string format read by fromString(): one identifier as it is,
     * several (or none) as a serialized list of strings.
     *
     * @param mixed $identifiers
     *
     * @return string
     */
    public static function toString( $identifiers )
    {
        $identifiers = self::normalize( $identifiers );
        if ( count( $identifiers ) == 1 )
        {
            return $identifiers[0];
        }

        return serialize( $identifiers );
    }

    /**
     * Whether a string starts like a serialized PHP value.
     *
     * @param string $string
     *
     * @return bool
     */
    protected static function looksSerialized( $string )
    {
        return $string === 'N;' || preg_match( '/^[abidsOCE]:/', $string ) === 1;
    }

    /**
     * unserialize() that never creates an object of a real class and never
     * raises: $ok says whether the string was valid serialized data.
     *
     * @param string $string
     * @param bool $ok
     *
     * @return mixed
     */
    protected static function safeUnserialize( $string, &$ok )
    {
        $ok = false;

        set_error_handler( function () { return true; } );
        try
        {
            $value = unserialize( $string, array( 'allowed_classes' => false ) );
        }
        catch ( \Throwable $e )
        {
            restore_error_handler();
            return null;
        }
        restore_error_handler();

        $ok = ( $value !== false || $string === 'b:0;' );

        return $ok ? $value : null;
    }

    /**
     * Appends the identifiers to an object attribute's package element, as
     * <identifiers><identifier>...</identifier></identifiers>.
     *
     * @param DOMElement $attributeNode
     * @param mixed $identifiers
     */
    public static function toDOM( DOMElement $attributeNode, $identifiers )
    {
        $dom = $attributeNode->ownerDocument;
        $list = $dom->createElement( 'identifiers' );
        foreach ( self::normalize( $identifiers ) as $identifier )
        {
            $node = $dom->createElement( 'identifier' );
            $node->appendChild( $dom->createTextNode( $identifier ) );
            $list->appendChild( $node );
        }
        $attributeNode->appendChild( $list );
    }

    /**
     * Reads what toDOM() wrote.
     *
     * @param DOMElement $attributeNode
     *
     * @return string[]|null null when the element carries no identifiers element
     */
    public static function fromDOM( DOMElement $attributeNode )
    {
        $list = $attributeNode->getElementsByTagName( 'identifiers' )->item( 0 );
        if ( $list === null )
        {
            return null;
        }

        $identifiers = array();
        foreach ( $list->getElementsByTagName( 'identifier' ) as $node )
        {
            if ( $node->textContent !== '' )
            {
                $identifiers[] = $node->textContent;
            }
        }

        return $identifiers;
    }
}
