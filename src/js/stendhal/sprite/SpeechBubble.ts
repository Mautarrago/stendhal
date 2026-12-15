/***************************************************************************
 *                   (C) Copyright 2003-2024 - Stendhal                    *
 ***************************************************************************
 *                                                                         *
 *   This program is free software; you can redistribute it and/or modify  *
 *   it under the terms of the GNU Affero General Public License as        *
 *   published by the Free Software Foundation; either version 3 of the    *
 *   License, or (at your option) any later version.                       *
 *                                                                         *
 ***************************************************************************/

import { stendhal } from "../stendhal";

import { TextBubble } from "./TextBubble";

import { Color } from "../data/color/Color";

import { RPEntity } from "../entity/RPEntity";

import { Pair } from "../util/Pair";
import { Speech } from "../util/Speech";
import { RenderingContext2D } from "util/Types";
import { ViewPort } from "ui/ViewPort";


export class SpeechBubble extends TextBubble {

	private entity: RPEntity;
	private offsetY: number;

	/** Formatted sections. */
	private parts: Pair<string, string>[];
	private readonly mobile: boolean;


	constructor(text: string, entity: RPEntity) {
		let viewPort = ViewPort.get();
		text = text.replace(/\\\\/g, "\\");
		const mobile = document.documentElement.classList.contains("velkron-mobile");
		super(mobile ? text : ((text.length > 30) ? (text.substring(0, 30) + "...") : text));
		this.mobile = mobile;
		this.entity = entity;

		this.parts = [];
		this.segregate(this.parts);

		this.offsetY = 0;
		// find free text bubble position
		const x = this.getX(), y = this.getY();
		for (const bubble of viewPort.textSprites) {
			if (x == bubble.getX() && y + this.offsetY == bubble.getY()) {
				this.offsetY += viewPort.targetTileHeight / 2;
			}
		}

		this.duration = Math.max(
				TextBubble.STANDARD_DUR,
				this.text.length * TextBubble.STANDARD_DUR / 50);
	}

	override draw(ctx: RenderingContext2D): boolean {
		if (this.mobile) {
			return this.drawMobile(ctx);
		}
		ctx.lineWidth = 2;
		ctx.font = "14px Arial";
		ctx.fillStyle = Color.WHITE;
		ctx.strokeStyle = Color.BLACK;

		if (this.width < 0 || this.height < 0) {
			// get width of text
			this.width = ctx.measureText(this.text).width + 8;
			this.height = 20;
		}

		let x = this.getX(), y = this.getY();
		Speech.drawBubbleRounded(ctx, x, y, this.width, this.height);

		x += 4;
		ctx.save();
		for (const p of this.parts) {
			ctx.fillStyle = p.first;
			ctx.fillText(p.second, x, y + TextBubble.adjustY);
			x += ctx.measureText(p.second).width;
		}
		ctx.restore();

		return this.expired();
	}


	private drawMobile(ctx: RenderingContext2D): boolean {
		if (this.expired()) { return true; }
		if (!this.entity.inView()) { return false; }
		ctx.save();
		ctx.font = "16px Arial";
		const maxWidth = Math.max(100, Math.min(300, ViewPort.get().width - 20));
		const lines: string[] = [];
		let line = "";
		for (const word of this.text.split(/\s+/)) {
			if (!word) { continue; }
			const next = line ? line + " " + word : word;
			if (line && ctx.measureText(next).width > maxWidth - 16) {
				lines.push(line);
				line = word;
			} else {
				line = next;
			}
		}
		if (line) { lines.push(line); }
		if (lines.length > 5) {
			lines.length = 4;
			lines.push("… veja a fala completa no chat");
		}
		this.width = Math.min(maxWidth, Math.max(80, ...lines.map(l => ctx.measureText(l).width + 16)));
		this.height = lines.length * 20 + 12;
		const x = this.getX(), y = this.getY();
		ctx.fillStyle = "#fff1d4";
		ctx.strokeStyle = "#4b3625";
		ctx.lineWidth = 1.5;
		Speech.drawBubbleRounded(ctx, x, y, this.width, this.height);
		ctx.fillStyle = "#2c2119";
		for (let i = 0; i < lines.length; i++) {
			ctx.fillText(lines[i], x + 8, y + 19 + i * 20, this.width - 16);
		}
		ctx.restore();
		return false;
	}

	override getX(): number {
		if (this.mobile) {
			const view = ViewPort.get();
			const x = this.entity["_x"] * 32 + 16 - this.width / 2;
			return Math.max(view.offsetX + 2, Math.min(x, view.offsetX + view.width - this.width - 2));
		}
		let x = this.entity["_x"] * 32 + (32 * this.entity["width"]);
		if (this.entity.inView()) {
			let viewPort = ViewPort.get();
			// keep on screen while entity is visible (border is 1 pixel)
			const overdraw = x + this.width - (viewPort.offsetX + viewPort.width) + 1;
			x = overdraw > 0 ? x - overdraw : x;
		}
		return x;
	}

	override getY(): number {
		if (this.mobile) {
			const view = ViewPort.get();
			return Math.max(view.offsetY + 2, this.entity["_y"] * 32 - 28 - this.height);
		}
		let y = this.entity["_y"] * 32 - 16 - (32 * (this.entity["height"] - 1)) + this.offsetY - TextBubble.adjustY;
		if (this.entity.inView()) {
			let viewPort = ViewPort.get();
			// keep on screen while entity is visible (border is 1 pixel)
			y = y < viewPort.offsetY + 1 ? viewPort.offsetY + 1 : y;
		}
		return y;
	}
}
