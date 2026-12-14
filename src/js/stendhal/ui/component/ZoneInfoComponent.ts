/***************************************************************************
 *                (C) Copyright 2003-2023 - Faiumoni e. V.                 *
 ***************************************************************************
 *                                                                         *
 *   This program is free software; you can redistribute it and/or modify  *
 *   it under the terms of the GNU Affero General Public License as        *
 *   published by the Free Software Foundation; either version 3 of the    *
 *   License, or (at your option) any later version.                       *
 *                                                                         *
 ***************************************************************************/

import { ptLabel } from "../../util/PortugueseBR";
import { Component } from "../toolkit/Component";

import { marauroa } from "marauroa"

/**
 * zone info
 */
export class ZoneInfoComponent extends Component {
	private readonly DANGER_LEVEL_DESCRIPTIONS = [
		"A área parece segura.",
		"A área parece relativamente segura.",
		"A área parece um pouco perigosa.",
		"A área parece perigosa.",
		"A área parece muito perigosa!",
		"A área é extremamente perigosa. Fuja!"];


	constructor() {
		super("zoneinfo");
	}


	public zoneChange(zoneinfo: any) {
		document.getElementById("zonename")!.textContent = ptLabel(zoneinfo["readable_name"]);
		if (marauroa.me) {
			let dangerLevel = Number.parseFloat(zoneinfo["danger_level"]);
			let skulls = Math.min(5, Math.round(2 * dangerLevel / (Number.parseInt(marauroa.me.level, 10) + 3)));
			let div = document.getElementById("skulls")!;
			if (skulls === 0) {
				div.style.height = "0";
			} else {
				div.style.height = "16px";
			}
			div.style.width = (skulls * 20) + "px";
			this.componentElement.title = this.DANGER_LEVEL_DESCRIPTIONS[skulls];
		}
	};

}
